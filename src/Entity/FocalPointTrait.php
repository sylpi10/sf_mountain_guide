<?php

namespace App\Entity;

/**
 * Point focal d'une photo, en % (0 = gauche / haut, 100 = droite / bas) : zone gardée visible
 * quand la photo est recadrée (object-fit: cover), quel que soit le format (bandeau, carte, mobile).
 */
trait FocalPointTrait
{
    // vide ou hors bornes : centre
    private static function clampFocus(?int $value): int
    {
        return null === $value ? 50 : max(0, min(100, $value));
    }

    // valeur CSS object-position ; null au centre (comportement par défaut du navigateur)
    private static function focusPosition(int $x, int $y): ?string
    {
        return 50 === $x && 50 === $y ? null : sprintf('%d%% %d%%', $x, $y);
    }
}
