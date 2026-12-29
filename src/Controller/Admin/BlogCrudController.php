<?php

namespace App\Controller\Admin;

use App\Entity\Blog;
use EasyCorp\Bundle\EasyAdminBundle\Config\Action;
use EasyCorp\Bundle\EasyAdminBundle\Config\Actions;
use EasyCorp\Bundle\EasyAdminBundle\Config\Crud;
use EasyCorp\Bundle\EasyAdminBundle\Controller\AbstractCrudController;
use EasyCorp\Bundle\EasyAdminBundle\Field\AssociationField;
use EasyCorp\Bundle\EasyAdminBundle\Field\FormField;
use EasyCorp\Bundle\EasyAdminBundle\Field\ImageField;
use EasyCorp\Bundle\EasyAdminBundle\Field\TextareaField;
use EasyCorp\Bundle\EasyAdminBundle\Field\TextField;
use Symfony\Component\Security\Csrf\CsrfTokenManagerInterface;
use Vich\UploaderBundle\Form\Type\VichImageType;

class BlogCrudController extends AbstractCrudController
{
    use AutoTranslateTrait;
    use RichTextEditorTrait;

    public function __construct(private CsrfTokenManagerInterface $csrfTokenManager)
    {
    }

    public static function getEntityFqcn(): string
    {
        return Blog::class;
    }

    public function configureFields(string $pageName): iterable
    {
        return [
            TextField::new('title', 'Titre'),
            TextField::new('englishTitle', 'Titre anglais'),
            $this->richTextField('content', 'Mon texte', required: true)
                ->setHelp('Titres, photos côte à côte, modèle pour ChatGPT : voir « Charte graphique » dans le menu.'),
            $this->richTextField('englishContent', 'Mon texte en anglais')
                ->setHelp('Photos et liens internes : reprendre ceux du texte français, les liens mènent automatiquement à la page anglaise.'),
            TextField::new('location', 'Lieu'),
            AssociationField::new('category', 'Catégorie')
                ->setHelp('Filtre du blog. Les catégories se gèrent dans « Blog > Catégories ».'),
            ImageField::new('image', 'Image')
                ->onlyOnIndex()
                ->setBasePath('/uploads'),
            TextField::new('imageFile')
                ->onlyOnForms()
                ->setFormType(VichImageType::class),
            AssociationField::new('comments', 'Nb de coms')
                ->onlyOnIndex(),

            FormField::addFieldset('Google (facultatif)')->collapsible(),
            TextField::new('seoTitle', 'Titre Google (FR)')
                ->setHelp('Titre de l\'onglet et du lien dans Google : 60 caractères max. Si vide : « Titre - Directicimes ».')
                ->setMaxLength(70)
                ->onlyOnForms(),
            TextField::new('seoTitleEn', 'Titre Google (EN)')->setMaxLength(70)->onlyOnForms(),
            TextareaField::new('metaDescription', 'Description Google (FR)')
                ->setNumOfRows(3)
                ->setMaxLength(255)
                ->setHelp('Texte affiché sous le lien dans Google : 150 à 160 caractères. Si vide : le début de l\'article.')
                ->onlyOnForms(),
            TextareaField::new('metaDescriptionEn', 'Description Google (EN)')->setNumOfRows(3)->setMaxLength(255)->onlyOnForms(),
        ];
    }

    public function configureCrud(Crud $crud): Crud
    {
        return $crud
            ->setPageTitle('index', 'Articles')
            ->setPageTitle('edit', 'Modifier Un Article')
            ->setPageTitle('new', 'Créer Un Article');
    }

    public function configureActions(Actions $actions): Actions
    {
        return $this->addTranslateAction($actions, 'blog')

            ->add(Crud::PAGE_INDEX, Action::DETAIL)
            // ...
            ->update(Crud::PAGE_INDEX, Action::NEW, function (Action $action) {
                return $action->setIcon('fa fa-plus')->setLabel('Ajouter un Article');
            })
            ->update(Crud::PAGE_INDEX, Action::EDIT, function (Action $action) {
                return $action->setIcon('fa fa-pencil-alt')->setLabel('Modifier');
            })
            ->update(Crud::PAGE_EDIT, Action::SAVE_AND_CONTINUE, function (Action $action) {
                return $action->setIcon('fa fa-pencil-alt')->setLabel('Sauver et continuer l\'édition');
            })
            ->update(Crud::PAGE_EDIT, Action::SAVE_AND_RETURN, function (Action $action) {
                return $action->setIcon('fa fa-check')->setLabel('Enregister');
            })
            ->update(Crud::PAGE_INDEX, Action::DETAIL, function (Action $action) {
                return $action->setIcon('fa fa-eye')->setLabel('Détails');
            })

            ->update(Crud::PAGE_DETAIL, Action::DELETE, function (Action $action) {
                return $action->setIcon('fa fa-trash')->setLabel('Supprimer');
            })
            ->update(Crud::PAGE_DETAIL, Action::EDIT, function (Action $action) {
                return $action->setIcon('fa fa-pencil')->setLabel('Modifier');
            })

            ->update(Crud::PAGE_INDEX, Action::DELETE, function (Action $action) {
                return $action->setIcon('fa fa-times')->setLabel('Supprimer');
            })

            ->update(Crud::PAGE_NEW, Action::SAVE_AND_ADD_ANOTHER, function (Action $action) {
                return $action->setIcon('fa fa-plus')->setLabel('Sauver et Créer un autre');
            })
            ->update(Crud::PAGE_NEW, Action::SAVE_AND_RETURN, function (Action $action) {
                return $action->setIcon('fa fa-check')->setLabel('Valider');
            })
            // in PHP 7.4 and newer you can use arrow functions
            // ->update(Crud::PAGE_INDEX, Action::NEW,
            //     fn (Action $action) => $action->setIcon('fa fa-file-alt')->setLabel(false))
        ;
    }
}
