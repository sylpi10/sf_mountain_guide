<?php

namespace App\Translation;

use App\Entity\Blog;
use App\Entity\Discipline;
use App\Entity\Faq;
use App\Entity\Outing;

/**
 * Entités qui ont le bouton « Traduire en anglais » dans l'admin, et leurs paires de champs FR → EN.
 * Seuls ces champs peuvent être traduits : tout autre champ envoyé à la route est ignoré.
 */
final class TranslationMap
{
    /**
     * @return array<string, array{class: class-string, fields: array<string, TranslatableField>}>
     */
    public static function all(): array
    {
        return [
            'outing' => [
                'class' => Outing::class,
                'fields' => [
                    'title' => new TranslatableField('titleEn', maxLength: 150, slugSource: true),
                    'teaser' => new TranslatableField('teaserEn'),
                    'imageAlt' => new TranslatableField('imageAltEn', maxLength: 255),
                    'content' => new TranslatableField('contentEn', html: true),
                    'prerequisites' => new TranslatableField('prerequisitesEn'),
                    'duration' => new TranslatableField('durationEn', maxLength: 100),
                    'audience' => new TranslatableField('audienceEn', maxLength: 150),
                    'period' => new TranslatableField('periodEn', maxLength: 150),
                    'location' => new TranslatableField('locationEn', maxLength: 255),
                    'meetingPoint' => new TranslatableField('meetingPointEn', maxLength: 255),
                    'priceNote' => new TranslatableField('priceNoteEn', maxLength: 150),
                    'included' => new TranslatableField('includedEn'),
                    'notIncluded' => new TranslatableField('notIncludedEn'),
                    'equipmentToBring' => new TranslatableField('equipmentToBringEn'),
                    'equipmentProvided' => new TranslatableField('equipmentProvidedEn'),
                    'seoTitle' => new TranslatableField('seoTitleEn', maxLength: 70),
                    'metaDescription' => new TranslatableField('metaDescriptionEn', maxLength: 255),
                ],
            ],
            'discipline' => [
                'class' => Discipline::class,
                'fields' => [
                    'title' => new TranslatableField('englishTitle', maxLength: 255, slugSource: true),
                    'teaser' => new TranslatableField('teaserEn'),
                    'content' => new TranslatableField('englishContent', html: true),
                    'persNumber' => new TranslatableField('englishNbPers', html: true),
                    'duration' => new TranslatableField('englishDuration', maxLength: 255),
                    'location' => new TranslatableField('englishLocation'),
                    'price' => new TranslatableField('englishPrice', maxLength: 255),
                    'seoTitle' => new TranslatableField('seoTitleEn', maxLength: 70),
                    'metaDescription' => new TranslatableField('metaDescriptionEn', maxLength: 255),
                ],
            ],
            'blog' => [
                'class' => Blog::class,
                'fields' => [
                    'title' => new TranslatableField('englishTitle', maxLength: 255, slugSource: true),
                    'content' => new TranslatableField('englishContent', html: true),
                    'seoTitle' => new TranslatableField('seoTitleEn', maxLength: 70),
                    'metaDescription' => new TranslatableField('metaDescriptionEn', maxLength: 255),
                ],
            ],
            'faq' => [
                'class' => Faq::class,
                'fields' => [
                    'question' => new TranslatableField('questionEn', maxLength: 255),
                    'answer' => new TranslatableField('answerEn', html: true),
                ],
            ],
        ];
    }

    /**
     * @return array{class: class-string, fields: array<string, TranslatableField>}|null
     */
    public static function get(string $entity): ?array
    {
        return self::all()[$entity] ?? null;
    }
}
