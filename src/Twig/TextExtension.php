<?php

namespace App\Twig;

use App\Service\InternalLinkLocalizer;
use Twig\Extension\AbstractExtension;
use Twig\TwigFilter;

class TextExtension extends AbstractExtension
{
    public function __construct(private ?InternalLinkLocalizer $links = null)
    {
    }

    public function getFilters(): array
    {
        return [
            new TwigFilter('plain_text', [$this, 'plainText']),
            new TwigFilter('rich_text', [$this, 'richText'], ['is_safe' => ['html']]),
        ];
    }

    /**
     * Convertit du HTML riche (éventuellement encodé plusieurs fois) en texte brut sur une ligne.
     */
    public function plainText(?string $html, int $length = 160): string
    {
        // espace avant chaque balise : "</h3><p>Vous" ne doit pas donner "…vigilanceVous"
        $text = preg_replace('/<[^>]*>/', ' $0', (string) $html) ?? (string) $html;
        for ($i = 0; $i < 3; ++$i) {
            $text = html_entity_decode(strip_tags($text), ENT_QUOTES | ENT_HTML5, 'UTF-8');
        }
        $text = preg_replace('/[\s\x{00A0}]+/u', ' ', $text) ?? $text;

        return mb_strimwidth(trim($text), 0, $length, '…', 'UTF-8');
    }

    /**
     * Texte de l'éditeur de l'admin, prêt à afficher : titres calés sous ceux de la page, images avec alt,
     * liens internes vers la version de la page dans la langue affichée.
     * $topLevel : balise du premier niveau de titre (2 = h2 ; 3 si le texte est déjà sous un h2 de la page,
     * avec la classe CSS rich-text--nested). Les h1 des anciens textes comptent comme des h2.
     */
    public function richText(?string $html, int $topLevel = 2): string
    {
        $html = preg_replace_callback(
            '#<(/?)h([1-6])\b#i',
            static fn (array $m) => '<'.$m[1].'h'.min(6, max(2, (int) $m[2]) + $topLevel - 2),
            (string) $html,
        ) ?? (string) $html;

        $html = $this->imgAlt($html);

        return $this->links?->localize($html) ?? $html;
    }

    /**
     * Images du contenu riche sans attribut alt : ajoute alt="" (image décorative) pour que le lecteur d'écran
     * n'annonce pas le nom du fichier. Une description saisie dans l'éditeur (alt présent) est conservée.
     */
    public function imgAlt(?string $html): string
    {
        return preg_replace('/<img\b(?![^>]*\balt\s*=)/i', '<img alt=""', (string) $html) ?? (string) $html;
    }
}
