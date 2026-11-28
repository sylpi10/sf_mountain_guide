<?php

namespace App\Twig;

use Twig\Extension\AbstractExtension;
use Twig\TwigFilter;

class TextExtension extends AbstractExtension
{
    public function getFilters(): array
    {
        return [
            new TwigFilter('plain_text', [$this, 'plainText']),
            new TwigFilter('img_alt', [$this, 'imgAlt']),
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
     * Images du contenu riche sans attribut alt : ajoute alt="" (image décorative) pour que le lecteur d'écran
     * n'annonce pas le nom du fichier. Une description saisie dans l'éditeur (alt présent) est conservée.
     */
    public function imgAlt(?string $html): string
    {
        return preg_replace('/<img\b(?![^>]*\balt\s*=)/i', '<img alt=""', (string) $html) ?? (string) $html;
    }
}
