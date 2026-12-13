<?php

namespace App\Translation;

use Psr\Log\LoggerInterface;
use Symfony\Component\DependencyInjection\Attribute\Autowire;
use Symfony\Contracts\HttpClient\Exception\ExceptionInterface;
use Symfony\Contracts\HttpClient\HttpClientInterface;

/**
 * Traduction FR → EN via l'API DeepL (https://developers.deepl.com/docs/api-reference/translate).
 * Clé gratuite (se termine par « :fx ») → api-free.deepl.com, clé payante → api.deepl.com.
 */
final class DeeplTranslator implements MachineTranslator
{
    // limite DeepL : 50 textes par requête
    private const BATCH_SIZE = 50;

    public function __construct(
        private HttpClientInterface $httpClient,
        private LoggerInterface $logger,
        #[Autowire(env: 'DEEPL_API_KEY')] private string $apiKey,
        // glossaire montagne (ski de rando → ski touring…), créé une fois via l'API DeepL ; vide = aucun
        #[Autowire(env: 'DEEPL_GLOSSARY_ID')] private string $glossaryId,
        // EN-GB ou EN-US (défaut dans config/services.yaml)
        #[Autowire(env: 'DEEPL_TARGET_LANG')] private string $targetLang,
    ) {
    }

    public function usesGlossary(): bool
    {
        return '' !== $this->glossaryId;
    }

    public function translate(array $texts, bool $html): array
    {
        if ([] === $texts) {
            return [];
        }
        if ('' === $this->apiKey) {
            throw new TranslationFailed('Traduction automatique non configurée (clé DeepL manquante).');
        }

        $translations = [];
        foreach (array_chunk($texts, self::BATCH_SIZE) as $batch) {
            array_push($translations, ...$this->request($batch, $html));
        }

        return $translations;
    }

    /**
     * @param list<string> $texts
     *
     * @return list<string>
     */
    private function request(array $texts, bool $html): array
    {
        $body = [
            'text' => $texts,
            'source_lang' => 'FR',
            'target_lang' => $this->targetLang,
            'preserve_formatting' => true,
        ];
        if ($html) {
            $body['tag_handling'] = 'html';
        }
        if ('' !== $this->glossaryId) {
            $body['glossary_id'] = $this->glossaryId;
        }

        try {
            $response = $this->httpClient->request('POST', $this->endpoint(), [
                'headers' => ['Authorization' => 'DeepL-Auth-Key '.$this->apiKey],
                'json' => $body,
                // serveur injoignable ou lent : on abandonne avant que le bouton de l'admin ne reste figé
                'timeout' => 10,
                'max_duration' => 25,
            ]);
            $status = $response->getStatusCode();
            if (200 !== $status) {
                $this->logger->error('DeepL : réponse HTTP {status}', ['status' => $status, 'body' => mb_substr($response->getContent(false), 0, 500)]);
                throw new TranslationFailed(self::errorMessage($status));
            }
            $data = $response->toArray();
        } catch (ExceptionInterface $e) {
            // détail technique (DNS, connexion refusée, délai dépassé…) dans var/log/prod.log
            $this->logger->error('DeepL injoignable : {message}', ['message' => $e->getMessage(), 'endpoint' => $this->endpoint()]);
            throw new TranslationFailed('Service de traduction injoignable, réessayez plus tard.');
        }

        $translations = array_column($data['translations'] ?? [], 'text');
        if (\count($translations) !== \count($texts)) {
            throw new TranslationFailed('Réponse inattendue du service de traduction.');
        }

        return $translations;
    }

    private static function errorMessage(int $status): string
    {
        return match ($status) {
            403 => 'Clé DeepL refusée.',
            429 => 'Trop de demandes de traduction, réessayez dans un instant.',
            456 => 'Quota mensuel de traduction DeepL atteint.',
            default => 'Le service de traduction a répondu une erreur ('.$status.').',
        };
    }

    private function endpoint(): string
    {
        return self::baseUrl($this->apiKey).'/v2/translate';
    }

    // clé gratuite (« :fx ») → api-free.deepl.com, clé payante → api.deepl.com
    public static function baseUrl(string $apiKey): string
    {
        return str_ends_with($apiKey, ':fx') ? 'https://api-free.deepl.com' : 'https://api.deepl.com';
    }
}
