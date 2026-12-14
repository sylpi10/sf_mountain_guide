<?php

namespace App\Controller\Admin;

use App\Translation\EntityTranslator;
use App\Translation\TranslationFailed;
use App\Translation\TranslationMap;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Http\Attribute\IsGranted;

/**
 * Bouton « Traduire en anglais » des formulaires admin (js/admin-translate.js) :
 * reçoit les champs FR du formulaire, renvoie les propositions EN. Rien n'est enregistré ici.
 */
#[IsGranted('ROLE_ADMIN')]
class TranslateController extends AbstractController
{
    public const CSRF_ID = 'admin_translate';

    #[Route(
        path: '/admin/translate/{entity}/{id}',
        name: 'admin_translate',
        requirements: ['entity' => 'outing|discipline|blog|faq', 'id' => '\d+'],
        defaults: ['id' => null],
        methods: ['POST'],
    )]
    public function translate(
        string $entity,
        ?int $id,
        Request $request,
        EntityTranslator $entityTranslator,
        EntityManagerInterface $entityManager,
    ): JsonResponse {
        if (!$this->isCsrfTokenValid(self::CSRF_ID, $request->headers->get('X-CSRF-Token'))) {
            return $this->error('Session expirée, rechargez la page.', 403);
        }

        $config = TranslationMap::get($entity) ?? throw $this->createNotFoundException();
        $stored = null === $id ? null : ($entityManager->find($config['class'], $id) ?? throw $this->createNotFoundException());

        $source = $request->toArray()['fields'] ?? null;
        if (!\is_array($source)) {
            return $this->error('Aucun texte à traduire.');
        }

        try {
            return new JsonResponse($entityTranslator->translate($entity, $source, $stored));
        } catch (TranslationFailed $e) {
            return $this->error($e->getMessage(), 502);
        }
    }

    private function error(string $message, int $status = 400): JsonResponse
    {
        return new JsonResponse(['error' => $message], $status);
    }
}
