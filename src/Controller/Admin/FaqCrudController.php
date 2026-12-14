<?php

namespace App\Controller\Admin;

use App\Entity\Faq;
use EasyCorp\Bundle\EasyAdminBundle\Config\Actions;
use EasyCorp\Bundle\EasyAdminBundle\Config\Crud;
use EasyCorp\Bundle\EasyAdminBundle\Config\Filters;
use EasyCorp\Bundle\EasyAdminBundle\Controller\AbstractCrudController;
use EasyCorp\Bundle\EasyAdminBundle\Field\AssociationField;
use EasyCorp\Bundle\EasyAdminBundle\Field\BooleanField;
use EasyCorp\Bundle\EasyAdminBundle\Field\IntegerField;
use EasyCorp\Bundle\EasyAdminBundle\Field\TextField;
use EasyCorp\Bundle\EasyAdminBundle\Filter\EntityFilter;
use Symfony\Component\Security\Csrf\CsrfTokenManagerInterface;

class FaqCrudController extends AbstractCrudController
{
    use AutoTranslateTrait;
    use RichTextEditorTrait;

    public function __construct(private CsrfTokenManagerInterface $csrfTokenManager)
    {
    }

    public static function getEntityFqcn(): string
    {
        return Faq::class;
    }

    public function configureCrud(Crud $crud): Crud
    {
        $help = 'La question n\'apparaît sur la page FAQ qu\'une fois « Publiée » cochée. Champs EN vides = texte FR affiché.';

        return $crud
            ->setEntityLabelInSingular('Question')
            ->setEntityLabelInPlural('Questions')
            ->setPageTitle('index', 'FAQ : questions')
            ->setPageTitle('edit', fn (Faq $faq) => 'Modifier : '.$faq->getQuestion())
            ->setHelp('index', 'Questions / réponses de la page FAQ, rangées par rubrique (à créer dans « Rubriques »).')
            ->setHelp('new', $help)
            ->setHelp('edit', $help)
            ->setDefaultSort(['category' => 'ASC', 'position' => 'ASC', 'id' => 'ASC']);
    }

    public function configureFilters(Filters $filters): Filters
    {
        return $filters->add(EntityFilter::new('category', 'Rubrique'));
    }

    public function configureActions(Actions $actions): Actions
    {
        return $this->addTranslateAction($actions, 'faq');
    }

    public function configureFields(string $pageName): iterable
    {
        return [
            AssociationField::new('category', 'Rubrique'),
            TextField::new('question', 'Question (FR)'),
            TextField::new('questionEn', 'Question (EN)')->onlyOnForms(),
            $this->richTextField('answer', 'Réponse (FR)', required: true),
            $this->richTextField('answerEn', 'Réponse (EN)'),
            IntegerField::new('position', 'Ordre')->setHelp('Ordre dans la rubrique, de la plus petite à la plus grande valeur.'),
            BooleanField::new('isPublished', 'Publiée'),
        ];
    }
}
