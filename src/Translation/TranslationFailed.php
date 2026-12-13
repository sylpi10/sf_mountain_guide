<?php

namespace App\Translation;

/**
 * Traduction impossible (clé absente, quota DeepL atteint, service injoignable…).
 * Le message est affiché tel quel dans l'admin.
 */
final class TranslationFailed extends \RuntimeException
{
}
