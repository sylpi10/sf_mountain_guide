<?php

namespace App\Translation;

use Symfony\Component\PropertyAccess\PropertyAccess;

/**
 * Traduit les champs FR d'un formulaire admin en champs EN, selon TranslationMap.
 * N'écrit rien en base : renvoie des propositions que l'admin relit avant d'enregistrer.
 */
final class EntityTranslator
{
    public function __construct(private MachineTranslator $translator)
    {
    }

    /**
     * @param array<string, mixed> $source champ FR => texte saisi dans le formulaire
     * @param object|null          $stored entité telle qu'enregistrée (null pour une nouvelle fiche)
     *
     * @return array{translations: array<string, string>, warnings: array<string, string>, skipped: array<string, string>, glossary: bool}
     *
     * @throws TranslationFailed
     */
    public function translate(string $entity, array $source, ?object $stored = null): array
    {
        $fields = TranslationMap::get($entity)['fields'] ?? throw new \InvalidArgumentException('Entité non traduisible : '.$entity);

        $toTranslate = [];
        $skipped = [];
        foreach ($fields as $name => $field) {
            $text = $source[$name] ?? null;
            if (!\is_string($text) || '' === trim(strip_tags($text))) {
                continue;
            }
            if ($field->slugSource && $this->isLiveWithTitle($stored, $field->target)) {
                $skipped[$field->target] = 'Page en ligne : le titre anglais n\'est pas remplacé pour ne pas changer son adresse.';
                continue;
            }
            $toTranslate[$name] = $text;
        }

        $translations = [];
        // DeepL traite l'option HTML par requête : textes riches et textes simples envoyés séparément
        foreach ([true, false] as $html) {
            $group = array_filter($toTranslate, fn (string $name) => $fields[$name]->html === $html, \ARRAY_FILTER_USE_KEY);
            foreach ($html ? $this->translateHtml($group) : $this->translatePlain($group) as $name => $translated) {
                $translations[$fields[$name]->target] = $translated;
            }
        }

        $warnings = [];
        foreach ($fields as $field) {
            $length = isset($translations[$field->target]) ? mb_strlen($translations[$field->target]) : 0;
            if (null !== $field->maxLength && $length > $field->maxLength) {
                $warnings[$field->target] = \sprintf('%d caractères, %d maximum : à raccourcir.', $length, $field->maxLength);
            }
        }

        return ['translations' => $translations, 'warnings' => $warnings, 'skipped' => $skipped, 'glossary' => $this->translator->usesGlossary()];
    }

    /**
     * @param array<string, string> $texts
     *
     * @return array<string, string>
     */
    private function translateHtml(array $texts): array
    {
        if ([] === $texts) {
            return [];
        }

        return array_combine(array_keys($texts), $this->translator->translate(array_values($texts), true));
    }

    /**
     * Textes simples traduits ligne par ligne : les listes « un élément par ligne »
     * (matériel, le prix comprend…) gardent exactement leur découpage.
     *
     * @param array<string, string> $texts
     *
     * @return array<string, string>
     */
    private function translatePlain(array $texts): array
    {
        $lines = [];
        foreach ($texts as $name => $text) {
            foreach (preg_split('/\R/u', $text) as $i => $line) {
                if ('' !== trim($line)) {
                    $lines[$name.'#'.$i] = trim($line);
                }
            }
        }
        if ([] === $lines) {
            return [];
        }
        $translatedLines = array_combine(array_keys($lines), $this->translator->translate(array_values($lines), false));

        $result = [];
        foreach ($texts as $name => $text) {
            $out = [];
            foreach (preg_split('/\R/u', $text) as $i => $line) {
                $out[] = $translatedLines[$name.'#'.$i] ?? '';
            }
            $result[$name] = trim(implode("\n", $out));
        }

        return $result;
    }

    // fiche déjà publiée avec un titre anglais : son URL anglaise est indexée par Google
    private function isLiveWithTitle(?object $stored, string $titleProperty): bool
    {
        if (null === $stored) {
            return false;
        }
        // les articles de blog n'ont pas de case « Publiée » : en ligne dès leur création
        $isLive = method_exists($stored, 'isPublished') ? $stored->isPublished() : true;
        $title = PropertyAccess::createPropertyAccessor()->getValue($stored, $titleProperty);

        return $isLive && \is_string($title) && '' !== trim($title);
    }
}
