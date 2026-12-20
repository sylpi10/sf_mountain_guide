<?php

namespace App\Controller\Admin;

use EasyCorp\Bundle\EasyAdminBundle\Field\IntegerField;

/**
 * Champs « point focal » (X / Y en %) d'une photo. assets/admin/admin-focal-point.js les repère
 * grâce aux attributs data-focus-* et ajoute sous la photo l'aperçu cliquable et les recadrages.
 */
trait FocalPointFieldsTrait
{
    /**
     * @param string $fileField champ VichImageType de la photo (ex. imageFile)
     * @param string $prefix    préfixe des propriétés de l'entité (ex. image → imageFocusX)
     * @param string $formats   recadrages à prévisualiser : hero (bandeau), card (cartes), séparés par des virgules
     */
    private function focalPointFields(string $fileField, string $prefix, string $formats): array
    {
        $field = fn (string $axis, string $label) => IntegerField::new($prefix.'Focus'.strtoupper($axis), $label)
            ->onlyOnForms()
            ->setRequired(false) // vide = centré
            ->setColumns(3)
            ->setFormTypeOption('attr', [
                'min' => 0,
                'max' => 100,
                'data-focus-image' => $fileField,
                'data-focus-axis' => $axis,
                'data-focus-formats' => $formats,
            ]);

        return [
            $field('x', 'Cadrage horizontal (%)')->setHelp('0 = bord gauche, 100 = bord droit.'),
            $field('y', 'Cadrage vertical (%)')->setHelp('0 = haut, 100 = bas.'),
        ];
    }
}
