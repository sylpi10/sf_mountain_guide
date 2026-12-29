<?php

namespace App\Controller\Admin;

// use EasyCorp\Bundle\EasyAdminBundle\Config\Crud;
use EasyCorp\Bundle\EasyAdminBundle\Attribute\AdminDashboard;
use EasyCorp\Bundle\EasyAdminBundle\Config\Assets;
use EasyCorp\Bundle\EasyAdminBundle\Config\Dashboard;
use EasyCorp\Bundle\EasyAdminBundle\Config\MenuItem;
use EasyCorp\Bundle\EasyAdminBundle\Config\Option\Font;
use EasyCorp\Bundle\EasyAdminBundle\Config\Option\GrayScale;
use EasyCorp\Bundle\EasyAdminBundle\Config\Theme;
use EasyCorp\Bundle\EasyAdminBundle\Controller\AbstractDashboardController;
// use EasyCorp\Bundle\EasyAdminBundle\Router\CrudUrlGenerator;
use EasyCorp\Bundle\EasyAdminBundle\Router\AdminUrlGenerator;
use Symfony\Component\HttpFoundation\Response;

#[AdminDashboard(routePath: '/admin', routeName: 'admin')]
class DashboardController extends AbstractDashboardController
{
    private AdminUrlGenerator $adminUrlGenerator;

    public function __construct(AdminUrlGenerator $adminUrlGenerator)
    {
        $this->adminUrlGenerator = $adminUrlGenerator;
    }

    public function index(): Response
    {
        $url = $this->adminUrlGenerator
            ->setController(DisciplineCrudController::class)
            // ->setAction('index')
            ->generateUrl();

        return $this->redirect($url);
    }

    public function configureDashboard(): Dashboard
    {
        return Dashboard::new()
            ->setTitle('Yoann Admin Space')
            // EasyAdmin 5.9 a refait son design (boutons noirs, gris neutres, police Inter) :
            // on revient au plus près de l'ancien look (bleu indigo, gris bleutés, police système)
            ->setTheme(Theme::new()
                ->primaryColor('hsl(230, 61%, 58%)', dark: 'hsl(224, 84%, 49%)')
                ->grays(GrayScale::SLATE, dark: GrayScale::NEUTRAL)
                ->radius('xs')
                ->font(base: Font::System, monospace: Font::System)
            );
    }

    // bouton « Traduire en anglais » des fiches (AutoTranslateTrait) et affichage des erreurs de formulaire
    public function configureAssets(): Assets
    {
        return parent::configureAssets()
            ->addCssFile('styles/admin-translate.css')
            ->addCssFile('styles/admin-focal-point.css')
            ->addJsFile('admin/admin-translate.js')
            ->addJsFile('admin/admin-focal-point.js')
            ->addJsFile('admin/admin-form-errors.js');
    }

    public function configureMenuItems(): iterable
    {
        yield MenuItem::linkToDashboard('Mon Dashboard', 'fa fa-home');
        yield MenuItem::subMenu('Activités', 'fas fa-skiing')->setSubItems([
            MenuItem::linkTo(OutingCrudController::class, 'Sorties'),
            MenuItem::linkTo(DisciplineCrudController::class, 'Disciplines'),
            MenuItem::linkTo(ActivityGroupCrudController::class, 'Groupes (Hiver, Été…)'),
        ]);
        yield MenuItem::linkTo(UserCrudController::class, 'Utilisateurs', 'fas fa-user');
        yield MenuItem::linkTo(AboutCrudController::class, 'About', 'fas fa-address-card');
        yield MenuItem::subMenu('Tarifs', 'fas fa-euro-sign')->setSubItems([
            MenuItem::linkTo(PricingGroupCrudController::class, 'Blocs de tarifs'),
            MenuItem::linkTo(PricingSectionCrudController::class, 'Sections'),
            MenuItem::linkTo(PricingPageCrudController::class, 'Saison et introduction'),
        ]);
        yield MenuItem::subMenu('FAQ', 'fas fa-question-circle')->setSubItems([
            MenuItem::linkTo(FaqCrudController::class, 'Questions'),
            MenuItem::linkTo(FaqCategoryCrudController::class, 'Rubriques'),
        ]);
        yield MenuItem::linkTo(ReviewCrudController::class, 'Avis clients', 'fas fa-star');
        yield MenuItem::linkTo(LegalPageCrudController::class, 'CGV / pages légales', 'fas fa-file-contract');
        yield MenuItem::linkTo(AreaPageCrudController::class, 'Pages secteurs (SEO)', 'fas fa-map-marked-alt');
        yield MenuItem::linkTo(SiteImageCrudController::class, 'Images du site', 'fas fa-image');
        yield MenuItem::linkTo(SiteTextCrudController::class, 'Textes de présentation des activités', 'fas fa-align-left');
        yield MenuItem::linkTo(NewsLetterSubscriberCrudController::class, 'Abonnés à la Newsletter', 'far fa-paper-plane');
        yield MenuItem::linkTo(ContactCrudController::class, 'Mails reçus', 'fas fa-envelope-open-text');
        yield MenuItem::linkTo(ContactRecipientCrudController::class, 'Destinataires des mails', 'fas fa-at');
        yield MenuItem::subMenu('Blog', 'fas fa-newspaper')->setSubItems([
            MenuItem::linkTo(BlogCrudController::class, 'Articles'),
            MenuItem::linkTo(BlogCategoryCrudController::class, 'Catégories'),
        ]);
        yield MenuItem::linkTo(CommentCrudController::class, 'Commentaires', 'fas fa-solid fa-comments');
        yield MenuItem::linkToRoute('Charte graphique', 'fas fa-palette', 'admin_style_guide');
    }
    // public function configureCrud(): Crud
    // {
    //     return Crud::new()
    //         // add your form theme here
    //         ->addFormTheme('@BundleName/Form/wysiwyg_widget.html.twig');
    // }
}
