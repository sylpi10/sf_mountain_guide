<?php

namespace App\Translation;

/**
 * Service de traduction FR → EN (DeepL en prod, remplaçable par un faux dans les tests).
 */
interface MachineTranslator
{
    /**
     * @param list<string> $texts textes français, dans l'ordre
     *
     * @return list<string> traductions anglaises, dans le même ordre
     *
     * @throws TranslationFailed
     */
    public function translate(array $texts, bool $html): array;

    // glossaire montagne configuré (affiché dans l'admin pour vérifier la config du serveur web)
    public function usesGlossary(): bool;
}
