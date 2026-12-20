<?php

namespace App\Controller\Admin;

use App\Translation\TranslationMap;
use EasyCorp\Bundle\EasyAdminBundle\Config\Action;
use EasyCorp\Bundle\EasyAdminBundle\Config\Actions;
use EasyCorp\Bundle\EasyAdminBundle\Config\Crud;

/**
 * Bouton « Traduire en anglais » sur les pages Créer / Modifier d'un CRUD déclaré dans TranslationMap.
 * Le clic est géré par assets/admin/admin-translate.js (chargé par le DashboardController).
 */
trait AutoTranslateTrait
{
    private function addTranslateAction(Actions $actions, string $entity): Actions
    {
        $fields = [];
        foreach (TranslationMap::get($entity)['fields'] ?? [] as $source => $field) {
            $fields[$source] = $field->target;
        }

        $translate = Action::new('translate', 'Traduire en anglais', 'fa fa-language')
            // le lien porte l'URL de la route (avec l'id en édition) ; le JS intercepte le clic
            ->linkToUrl(fn (object $instance) => $this->generateUrl('admin_translate', [
                'entity' => $entity,
                'id' => method_exists($instance, 'getId') ? $instance->getId() : null,
            ]))
            ->renderAsLink()
            ->setHtmlAttributes([
                'data-translate-fields' => json_encode($fields),
                'data-translate-token' => $this->container->get('security.csrf.token_manager')
                    ->getToken(TranslateController::CSRF_ID)->getValue(),
            ]);

        return $actions
            ->add(Crud::PAGE_NEW, $translate)
            ->add(Crud::PAGE_EDIT, $translate);
    }
}
