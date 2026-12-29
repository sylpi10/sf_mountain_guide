<?php

namespace App\Controller\Admin;

use EasyCorp\Bundle\EasyAdminBundle\Attribute\AdminRoute;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Response;

/**
 * Charte graphique consultable dans l'admin. Les valeurs et les exemples viennent des variables Sass du site
 * (assets/styles/admin-style-guide.scss) : la page suit donc les changements de style.
 */
class StyleGuideController extends AbstractController
{
    #[AdminRoute(path: '/charte-graphique', name: 'style_guide')]
    public function __invoke(): Response
    {
        return $this->render('admin/style_guide.html.twig');
    }
}
