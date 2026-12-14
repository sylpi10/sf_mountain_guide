<?php

namespace App\Controller\Admin;

use App\Entity\FaqCategory;
use EasyCorp\Bundle\EasyAdminBundle\Config\Crud;
use EasyCorp\Bundle\EasyAdminBundle\Controller\AbstractCrudController;
use EasyCorp\Bundle\EasyAdminBundle\Field\IntegerField;
use EasyCorp\Bundle\EasyAdminBundle\Field\TextField;

class FaqCategoryCrudController extends AbstractCrudController
{
    public static function getEntityFqcn(): string
    {
        return FaqCategory::class;
    }

    public function configureCrud(Crud $crud): Crud
    {
        return $crud
            ->setEntityLabelInSingular('Rubrique FAQ')
            ->setEntityLabelInPlural('Rubriques FAQ')
            ->setPageTitle('index', 'FAQ : rubriques')
            ->setHelp('index', 'Parties de la page FAQ (Réservation, Matériel, Météo et annulation…). Une rubrique sans question publiée n\'est pas affichée. Une rubrique qui contient des questions ne peut pas être supprimée.')
            ->setDefaultSort(['position' => 'ASC', 'id' => 'ASC']);
    }

    public function configureFields(string $pageName): iterable
    {
        return [
            TextField::new('name', 'Nom (FR)'),
            TextField::new('nameEn', 'Nom (EN)')->setHelp('Si vide, le nom FR est affiché.'),
            IntegerField::new('position', 'Ordre')->setHelp('Ordre des rubriques sur la page, de la plus petite à la plus grande valeur.'),
        ];
    }
}
