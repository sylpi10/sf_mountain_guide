<?php

namespace App\Controller;

use App\Entity\NewsLetterSubscriber;
use App\Form\NewsLetterSubscriberType;
use App\Repository\NewsLetterSubscriberRepository;
use App\Service\AltchaVerifier;
use App\Service\FailureAlerter;
use Doctrine\ORM\EntityManagerInterface;
use Psr\Log\LoggerInterface;
use Symfony\Bridge\Twig\Mime\TemplatedEmail;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\Form\FormError;
use Symfony\Component\Form\FormInterface;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\DependencyInjection\Attribute\Target;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpFoundation\UriSigner;
use Symfony\Component\Mailer\Exception\TransportExceptionInterface;
use Symfony\Component\Mailer\MailerInterface;
use Symfony\Component\Mime\Address;
use Symfony\Component\Mime\Email;
use Symfony\Component\RateLimiter\RateLimiterFactoryInterface;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Routing\Generator\UrlGeneratorInterface;
use Symfony\Contracts\Translation\TranslatorInterface;

class NewsLetterSubscriberController extends AbstractController
{
    // durée de validité du lien de confirmation ; passé ce délai, l'inscription non confirmée est supprimée
    private const CONFIRMATION_DAYS = 7;

    private MailerInterface $mailer;
    private NewsLetterSubscriberRepository $newsLetterRepository;
    private EntityManagerInterface $manager;
    private TranslatorInterface $translator;

    public function __construct(
        MailerInterface $mailer,
        NewsLetterSubscriberRepository $newsLetterRepository,
        EntityManagerInterface $manager,
        TranslatorInterface $translator,
        private LoggerInterface $logger,
        private FailureAlerter $alerter,
        private UriSigner $uriSigner,
        private AltchaVerifier $altcha,
        #[Target('newsletter_ip')]
        private RateLimiterFactoryInterface $newsletterIpLimiter,
        #[Target('newsletter_global')]
        private RateLimiterFactoryInterface $newsletterGlobalLimiter,
        // expéditeur = le compte du MAILER_DSN (SPF/DMARC)
        private string $mailerFrom,
    ) {
        $this->mailer = $mailer;
        $this->newsLetterRepository = $newsLetterRepository;
        $this->manager = $manager;
        $this->translator = $translator;
    }

    #[Route(path: '/newsletter', name: 'newsletter')]
    public function index(Request $request): Response
    {
        $formNews = $this->createForm(NewsLetterSubscriberType::class);
        $formNews->handleRequest($request);
        if ($formNews->isSubmitted() && $formNews->isValid()) {
            $session = $request->getSession();
            $honeypot = trim((string) $request->request->get('website', ''));
            $token = (string) $request->request->get('newsletter_token', '');
            $formTime = (int) $request->request->get('newsletter_time', 0);
            $sessionToken = (string) $session->get('newsletter_form_token', '');
            $now = time();
            $isTooFast = $formTime > 0 ? ($now - $formTime) < 4 : true;
            $isTooOld = $formTime > 0 ? ($now - $formTime) > 86400 : true;
            $tokenInvalid = '' === $token || $token !== $sessionToken;

            if ('' !== $honeypot || $tokenInvalid || $isTooFast || $isTooOld) {
                return $this->redirectToRoute('home');
            }

            // captcha : un visiteur dont le navigateur n'a pas résolu le défi voit l'erreur sous le formulaire
            if (!$this->altcha->verify($request->request->getString('altcha'))) {
                $this->logger->notice('Inscription newsletter refusée : captcha invalide');
                $formNews->addError(new FormError($this->translator->trans('The anti-spam check failed, please try again.')));

                return $this->renderForm($request, $formNews);
            }

            // limite de débit : par IP puis globale (une inscription = un mail envoyé)
            if (
                !$this->newsletterIpLimiter->create((string) $request->getClientIp())->consume()->isAccepted()
                || !$this->newsletterGlobalLimiter->create('newsletter')->consume()->isAccepted()
            ) {
                $this->logger->warning('Inscription newsletter refusée : limite de débit atteinte');
                $formNews->addError(new FormError($this->translator->trans('Too many attempts, please try again later.')));

                return $this->renderForm($request, $formNews);
            }

            // ménage : les inscriptions jamais confirmées disparaissent
            $this->newsLetterRepository->deleteUnconfirmedOlderThan(new \DateTimeImmutable('-'.self::CONFIRMATION_DAYS.' days'));

            /** @var NewsLetterSubscriber $subscriber */
            $subscriber = $formNews->getData();
            $existing = $this->newsLetterRepository->findOneBy(['email' => $subscriber->getEmail()]);

            if (null === $existing) {
                $this->manager->persist($subscriber);
                $this->manager->flush();
                $this->sendConfirmationMail($subscriber);
            } elseif (!$existing->isConfirmed() && $existing->getCreatedAt() < new \DateTimeImmutable('-1 hour')) {
                // inscription en attente : on renvoie le lien, au plus une fois par heure pour ne pas inonder la boîte
                $existing->setCreatedAt(new \DateTimeImmutable());
                $this->manager->flush();
                $this->sendConfirmationMail($existing);
            }
            // déjà abonné, ou lien envoyé il y a moins d'une heure : rien à envoyer

            // même message dans tous les cas : le formulaire ne doit pas révéler qui est déjà abonné
            $this->addFlash('success', $this->translator->trans(
                'Almost done! Check your mailbox and click the link in the email to confirm your subscription.',
            ));

            return $this->redirectToRoute('newsletter');
        }

        return $this->renderForm($request, $formNews);
    }

    /**
     * Défi du captcha ALTCHA, demandé par le widget au chargement du formulaire.
     */
    #[Route(path: '/newsletter/altcha-challenge', name: 'newsletter_altcha_challenge', methods: ['GET'])]
    public function altchaChallenge(): JsonResponse
    {
        $response = new JsonResponse($this->altcha->createChallenge());
        // un défi neuf à chaque fois (une solution n'est acceptée qu'une fois)
        $response->headers->set('Cache-Control', 'no-store');

        return $response;
    }

    /**
     * Lien de confirmation envoyé par mail (signé avec APP_SECRET, valable CONFIRMATION_DAYS jours).
     *
     * GET  : page avec un bouton « Confirmer » (les antivirus de messagerie ouvrent les liens :
     *        un simple GET ne doit pas inscrire la victime d'un bot)
     * POST : confirmation, puis mail de bienvenue à l'abonné et notification à l'admin
     */
    #[Route(path: '/newsletter/confirmation/{id}', name: 'newsletter_confirm', requirements: ['id' => '\d+'], methods: ['GET', 'POST'])]
    public function confirm(int $id, Request $request): Response
    {
        if (!$this->uriSigner->checkRequest($request)) {
            // lien modifié ou expiré (l'inscription non confirmée a alors été supprimée)
            return $this->render('news_letter/confirm.html.twig', [
                'subscriber' => null,
                'displayBtn' => false,
            ]);
        }

        $subscriber = $this->newsLetterRepository->find($id);

        if ($subscriber && !$subscriber->isConfirmed() && $request->isMethod('POST')) {
            $subscriber->confirm();
            $this->manager->flush();
            $this->logger->info('Inscription à la newsletter confirmée', ['subscriber_id' => $id]);

            $this->sendWelcomeMails($subscriber);

            // retour sur le même lien signé, qui affiche alors « inscription confirmée »
            return $this->redirect($request->getUri(), Response::HTTP_SEE_OTHER);
        }

        return $this->render('news_letter/confirm.html.twig', [
            'subscriber' => $subscriber,
            'displayBtn' => false,
        ]);
    }

    /**
     * Lien de désabonnement envoyé par mail. Signé avec APP_SECRET : impossible de fabriquer
     * le lien d'un autre abonné en changeant l'id.
     *
     * GET  : page de confirmation (les antivirus de messagerie ouvrent les liens, ils ne doivent pas désabonner)
     * POST : désabonnement, depuis le bouton de la page ou le bouton « Se désabonner » de la messagerie
     */
    #[Route(path: '/newsletter/desabonnement/{id}', name: 'newsletter_unsubscribe', requirements: ['id' => '\d+'], methods: ['GET', 'POST'])]
    public function unsubscribe(int $id, Request $request): Response
    {
        if (!$this->uriSigner->checkRequest($request)) {
            throw $this->createNotFoundException();
        }

        $subscriber = $this->newsLetterRepository->find($id);

        if ($subscriber && $request->isMethod('POST')) {
            // la même adresse a pu s'inscrire plusieurs fois : on retire toutes ses inscriptions
            foreach ($this->newsLetterRepository->findBy(['email' => $subscriber->getEmail()]) as $registration) {
                $this->manager->remove($registration);
            }
            $this->manager->flush();
            $this->logger->info('Désabonnement de la newsletter', ['subscriber_id' => $id]);

            // retour sur le même lien signé, qui affiche alors « vous êtes désabonné »
            return $this->redirect($request->getUri(), Response::HTTP_SEE_OTHER);
        }

        return $this->render('news_letter/unsubscribe.html.twig', [
            'subscriber' => $subscriber,
            'displayBtn' => false,
        ]);
    }

    private function unsubscribeUrl(NewsLetterSubscriber $subscriber): string
    {
        return $this->uriSigner->sign($this->generateUrl(
            'newsletter_unsubscribe',
            ['id' => $subscriber->getId()],
            UrlGeneratorInterface::ABSOLUTE_URL,
        ));
    }

    private function renderForm(Request $request, FormInterface $form): Response
    {
        [$newsletterToken, $newsletterTime] = $this->refreshNewsletterGuards($request);

        return $this->render('news_letter/newsLetter.html.twig', [
            'form' => $form,
            'displayBtn' => false,
            'newsletter_token' => $newsletterToken,
            'newsletter_time' => $newsletterTime,
        ]);
    }

    /**
     * Mail neutre (pas « bienvenue ») : il arrive aussi chez les victimes des bots, qui n'ont rien demandé.
     */
    private function sendConfirmationMail(NewsLetterSubscriber $subscriber): void
    {
        $confirmUrl = $this->uriSigner->sign(
            $this->generateUrl('newsletter_confirm', ['id' => $subscriber->getId()], UrlGeneratorInterface::ABSOLUTE_URL),
            new \DateInterval('P'.self::CONFIRMATION_DAYS.'D'),
        );

        $this->sendMail(
            new TemplatedEmail()
                ->from(new Address($this->mailerFrom, 'DirectiCimes'))
                ->to($subscriber->getEmail())
                ->replyTo('contact@directicimes.com')
                ->subject($this->translator->trans('Confirm your subscription to the Directicimes newsletter'))
                ->htmlTemplate('emails/newsletter_confirm.html.twig')
                ->textTemplate('emails/newsletter_confirm.txt.twig')
                ->context(['fullname' => $subscriber->getFullname(), 'confirm_url' => $confirmUrl]),
            $subscriber,
        );
    }

    private function sendWelcomeMails(NewsLetterSubscriber $subscriber): void
    {
        $fullname = $subscriber->getFullname();
        $email = $subscriber->getEmail();
        $from = new Address($this->mailerFrom, 'DirectiCimes');

        // mail de bienvenue à l'abonné, dans la langue du site, avec son lien de désabonnement
        $unsubscribeUrl = $this->unsubscribeUrl($subscriber);
        $welcome = new TemplatedEmail()
            ->from($from)
            ->to($email)
            ->replyTo('contact@directicimes.com')
            ->subject($this->translator->trans('Welcome to the Directicimes newsletter'))
            ->htmlTemplate('emails/newsletter_welcome.html.twig')
            ->textTemplate('emails/newsletter_welcome.txt.twig')
            ->context(['fullname' => $fullname, 'unsubscribe_url' => $unsubscribeUrl]);
        // bouton « Se désabonner » affiché par Gmail, Outlook… (désabonnement en un clic, RFC 8058)
        $welcome->getHeaders()
            ->addTextHeader('List-Unsubscribe', '<'.$unsubscribeUrl.'>')
            ->addTextHeader('List-Unsubscribe-Post', 'List-Unsubscribe=One-Click');
        $this->sendMail($welcome, $subscriber);

        // notification à l'admin, seulement pour les inscriptions confirmées
        $this->sendMail(
            new Email()
                ->from($from)
                ->to('contact@directicimes.com', 'georgesyn@gmail.com')
                ->subject('Nouvel abonné à la newsletter')
                ->text($fullname." s'est abonné à la newsletter. \nSon email est : ".$email.' !'),
            $subscriber,
        );
    }

    /**
     * L'abonné est déjà en base (consultable en admin) : un SMTP en panne ne doit pas faire une erreur 500 au visiteur.
     * Chaque mail est tenté séparément : l'échec de la confirmation n'empêche pas la notification à l'admin.
     */
    private function sendMail(Email $mail, NewsLetterSubscriber $subscriber): void
    {
        try {
            $this->mailer->send($mail);
        } catch (TransportExceptionInterface $e) {
            $this->logger->error("Envoi d'un mail de newsletter impossible", [
                'subscriber_id' => $subscriber->getId(),
                'subject' => $mail->getSubject(),
                'exception' => $e,
            ]);
            $this->alerter->alert(
                'Directicimes : mail de newsletter non envoye',
                sprintf('Abonné n°%d en base, mail « %s » pas envoyé.', $subscriber->getId(), $mail->getSubject()),
                $e,
            );
        }
    }

    private function refreshNewsletterGuards(Request $request): array
    {
        $token = bin2hex(random_bytes(16));
        $time = time();

        $session = $request->getSession();
        $session->set('newsletter_form_token', $token);
        $session->set('newsletter_form_time', $time);

        return [$token, $time];
    }
}
