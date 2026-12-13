<?php

namespace App\Translation;

/**
 * Un champ anglais rempli par la traduction automatique à partir de son champ français.
 */
final readonly class TranslatableField
{
    public function __construct(
        // propriété de l'entité qui reçoit la traduction (ex. titleEn, englishContent)
        public string $target,
        // texte riche (CKEditor / Trix) : les balises sont conservées par DeepL
        public bool $html = false,
        // longueur max (colonne en base ou limite Google) : au-delà, un avertissement est affiché
        public ?int $maxLength = null,
        // le slug de l'URL anglaise est tiré de ce champ : jamais remplacé sur une page en ligne
        public bool $slugSource = false,
    ) {
    }
}
