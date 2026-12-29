<?php

namespace App\Service;

use App\Entity\AreaPage;
use App\Entity\Blog;
use App\Entity\Discipline;
use App\Entity\LegalPage;
use App\Entity\Outing;
use App\Repository\AreaPageRepository;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Component\HttpFoundation\RequestStack;
use Symfony\Component\Routing\Exception\ExceptionInterface;
use Symfony\Component\Routing\Generator\UrlGeneratorInterface;
use Symfony\Component\Routing\Matcher\UrlMatcherInterface;

/**
 * Liens internes des textes de l'admin : réécrits à l'affichage vers la page dans la langue du visiteur
 * (/activites/ski-de-randonnee-7 devient /en/activities/ski-touring-7 sur une page anglaise, et inversement).
 * Le texte en base n'est pas modifié ; un lien externe, inconnu ou vers un fichier reste tel quel.
 */
final class InternalLinkLocalizer
{
    private const LINK = '~(<a\b[^>]*?\shref=")((?:https?://(?:www\.)?directicimes\.com)?)(/(?!/)[^"?\#]*|(?<=\.com)(?=["?\#]))([^"]*")~i';

    public function __construct(
        private RequestStack $requestStack,
        private UrlMatcherInterface $urlMatcher,
        private UrlGeneratorInterface $urlGenerator,
        private EntityManagerInterface $em,
        private AreaPageRepository $areaPages,
    ) {
    }

    public function localize(string $html): string
    {
        $locale = $this->requestStack->getCurrentRequest()?->getLocale();
        if (null === $locale) {
            return $html;
        }

        return preg_replace_callback(
            self::LINK,
            fn (array $m) => $m[1].$m[2].($this->translatePath($m[3], $locale) ?? $m[3]).$m[4],
            $html,
        ) ?? $html;
    }

    private function translatePath(string $path, string $locale): ?string
    {
        try {
            $match = $this->urlMatcher->match('/'.trim($path, '/'));
            // seules les pages traduites portent un _locale
            if (($match['_locale'] ?? $locale) === $locale) {
                return null;
            }
            // ancienne adresse d'une activité (/discipline/…)
            $route = 'detail' === $match['_route'] ? 'discipline' : $match['_route'];
            $params = $this->params($route, $match, $locale);

            return null === $params ? null : $this->urlGenerator->generate($route, ['_locale' => $locale] + $params);
        } catch (ExceptionInterface) {
            return null;
        }
    }

    /**
     * Paramètres de la route dans la langue demandée, null si la page n'existe pas (ou plus).
     *
     * @param array<string, mixed> $match
     *
     * @return array<string, mixed>|null
     */
    private function params(string $route, array $match, string $locale): ?array
    {
        switch ($route) {
            case 'discipline':
            case 'blog_detail':
                $page = $this->em->find('discipline' === $route ? Discipline::class : Blog::class, (int) $match['id']);

                return $page ? ['id' => $page->getId(), 'slug' => $page->getSlug($locale)] : null;
            case 'outing':
                $outing = $this->em->find(Outing::class, (int) $match['id']);

                return $outing ? [
                    'id' => $outing->getId(),
                    'slug' => $outing->getSlug($locale),
                    'disciplineSlug' => $outing->getDiscipline()->getSlug($locale),
                ] : null;
            case 'area_page':
                $page = $this->areaPages->findOneByAnySlug($match['slug']);

                return $page instanceof AreaPage ? ['slug' => $page->getSlug($locale)] : null;
            case 'legal_page':
                $slug = LegalPage::frenchSlug($match['slug']);

                return ['slug' => 'en' === $locale ? (LegalPage::SLUGS_EN[$slug] ?? $slug) : $slug];
            default:
                // accueil, activités, tarifs, blog, FAQ… : pas de paramètre
                return [];
        }
    }
}
