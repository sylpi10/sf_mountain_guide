<?php

namespace App\Command;

use App\Translation\DeeplTranslator;
use Symfony\Component\Console\Attribute\AsCommand;
use Symfony\Component\Console\Attribute\Option;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Style\SymfonyStyle;
use Symfony\Component\DependencyInjection\Attribute\Autowire;
use Symfony\Contracts\HttpClient\HttpClientInterface;

/**
 * Envoie le glossaire montagne (config/deepl/glossary-fr-en.tsv) à DeepL et affiche son id,
 * à mettre dans DEEPL_GLOSSARY_ID. Un glossaire DeepL ne se modifie pas : après chaque changement
 * du fichier, on en crée un nouveau (--replace supprime l'ancien une fois le nouveau créé).
 *
 * Le glossaire est lié au compte DeepL : la même clé en local et en prod = le même id partout.
 */
#[AsCommand(name: 'app:deepl:glossary', description: 'Crée sur DeepL le glossaire FR → EN à partir de config/deepl/glossary-fr-en.tsv')]
class DeeplGlossaryCommand
{
    public function __construct(
        private HttpClientInterface $httpClient,
        #[Autowire(env: 'DEEPL_API_KEY')] private string $apiKey,
        #[Autowire(env: 'DEEPL_GLOSSARY_ID')] private string $currentGlossaryId,
        #[Autowire('%kernel.project_dir%/config/deepl/glossary-fr-en.tsv')] private string $file,
    ) {
    }

    public function __invoke(
        SymfonyStyle $io,
        #[Option(description: 'Vérifie le fichier sans rien envoyer')] bool $dryRun = false,
        #[Option(description: 'Supprime le glossaire actuel (DEEPL_GLOSSARY_ID) après création du nouveau')] bool $replace = false,
    ): int {
        $errors = [];
        $entries = self::parse((string) @file_get_contents($this->file), $errors);
        if ([] !== $errors) {
            $io->error(array_merge(['Glossaire invalide ('.$this->file.') :'], $errors));

            return Command::FAILURE;
        }
        $io->writeln(\sprintf('%d entrées valides.', \count($entries)));
        if ($dryRun) {
            return Command::SUCCESS;
        }
        if ('' === $this->apiKey) {
            $io->error('DEEPL_API_KEY est vide.');

            return Command::FAILURE;
        }

        $headers = ['Authorization' => 'DeepL-Auth-Key '.$this->apiKey];
        $baseUrl = DeeplTranslator::baseUrl($this->apiKey);

        $response = $this->httpClient->request('POST', $baseUrl.'/v2/glossaries', [
            'headers' => $headers,
            'json' => [
                'name' => 'directicimes fr-en '.date('Y-m-d H:i'),
                'source_lang' => 'fr',
                // glossaire « en » : utilisable avec EN-GB comme EN-US
                'target_lang' => 'en',
                'entries' => implode("\n", array_map(fn ($fr, $en) => $fr."\t".$en, array_keys($entries), $entries)),
                'entries_format' => 'tsv',
            ],
        ]);
        if (201 !== $response->getStatusCode()) {
            $io->error('DeepL a refusé le glossaire ('.$response->getStatusCode().') : '.$response->getContent(false));

            return Command::FAILURE;
        }
        $glossaryId = $response->toArray()['glossary_id'];

        if ($replace && '' !== $this->currentGlossaryId && $this->currentGlossaryId !== $glossaryId) {
            $status = $this->httpClient->request('DELETE', $baseUrl.'/v2/glossaries/'.$this->currentGlossaryId, ['headers' => $headers])->getStatusCode();
            $io->writeln(204 === $status ? 'Ancien glossaire supprimé.' : 'Ancien glossaire non supprimé (réponse '.$status.').');
        }

        $io->success([
            'Glossaire créé : '.$glossaryId,
            'À mettre dans .env.local (local ET serveur) : DEEPL_GLOSSARY_ID='.$glossaryId,
            'puis : php bin/console cache:clear',
        ]);

        return Command::SUCCESS;
    }

    /**
     * Une entrée par ligne : « terme français<TAB>terme anglais ». Lignes vides et « # commentaire » ignorées.
     *
     * @param list<string> $errors
     *
     * @return array<string, string> terme FR => terme EN
     */
    public static function parse(string $content, array &$errors): array
    {
        $entries = [];
        $seen = [];
        foreach (preg_split('/\R/u', $content) as $i => $line) {
            $lineNumber = $i + 1;
            if ('' === trim($line) || str_starts_with(ltrim($line), '#')) {
                continue;
            }
            $parts = explode("\t", $line);
            if (2 !== \count($parts)) {
                $errors[] = \sprintf('ligne %d : il faut exactement une tabulation entre le français et l\'anglais', $lineNumber);
                continue;
            }
            [$fr, $en] = array_map('trim', $parts);
            if ('' === $fr || '' === $en) {
                $errors[] = \sprintf('ligne %d : terme vide', $lineNumber);
                continue;
            }
            $key = mb_strtolower($fr);
            if (isset($seen[$key])) {
                $errors[] = \sprintf('ligne %d : « %s » déjà présent ligne %d', $lineNumber, $fr, $seen[$key]);
                continue;
            }
            $seen[$key] = $lineNumber;
            $entries[$fr] = $en;
        }
        if ([] === $entries && [] === $errors) {
            $errors[] = 'aucune entrée';
        }

        return $entries;
    }
}
