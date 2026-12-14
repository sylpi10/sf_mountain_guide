<?php

namespace App\Controller;

use App\Repository\FaqRepository;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;

class FaqController extends AbstractController
{
    #[Route(path: ['fr' => '/faq', 'en' => '/en/faq'], name: 'faq')]
    public function index(FaqRepository $faqRepo): Response
    {
        // questions regroupées par rubrique, dans l'ordre des rubriques
        $sections = [];
        foreach ($faqRepo->findPublished() as $faq) {
            $category = $faq->getCategory();
            $sections[$category->getId()] ??= ['category' => $category, 'faqs' => []];
            $sections[$category->getId()]['faqs'][] = $faq;
        }

        return $this->render('faq/index.html.twig', [
            'sections' => $sections,
            'displayBtn' => true,
        ]);
    }
}
