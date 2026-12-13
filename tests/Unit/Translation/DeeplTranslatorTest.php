<?php

namespace App\Tests\Unit\Translation;

use App\Translation\DeeplTranslator;
use App\Translation\TranslationFailed;
use PHPUnit\Framework\TestCase;
use Psr\Log\NullLogger;
use Symfony\Component\HttpClient\Exception\TransportException;
use Symfony\Component\HttpClient\MockHttpClient;
use Symfony\Component\HttpClient\Response\MockResponse;

class DeeplTranslatorTest extends TestCase
{
    private function translator(MockHttpClient $client, string $key = 'abc:fx'): DeeplTranslator
    {
        return new DeeplTranslator($client, new NullLogger(), $key, '', 'EN-GB');
    }

    public function testTranslatesWithTheFreeApiAndATimeLimit(): void
    {
        $client = new MockHttpClient(function (string $method, string $url, array $options) {
            self::assertSame('https://api-free.deepl.com/v2/translate', $url);
            self::assertSame(25.0, (float) $options['max_duration']);

            return new MockResponse(json_encode(['translations' => [['text' => 'Hello']]]));
        });

        self::assertSame(['Hello'], $this->translator($client)->translate(['Bonjour'], false));
    }

    public function testUnreachableServiceGivesAReadableError(): void
    {
        $client = new MockHttpClient(fn () => throw new TransportException('Idle timeout reached'));

        $this->expectException(TranslationFailed::class);
        $this->expectExceptionMessage('injoignable');
        $this->translator($client)->translate(['Bonjour'], false);
    }

    public function testQuotaReached(): void
    {
        $client = new MockHttpClient(new MockResponse('{}', ['http_code' => 456]));

        $this->expectExceptionMessage('Quota');
        $this->translator($client)->translate(['Bonjour'], false);
    }

    public function testSendsTheGlossaryWhenConfigured(): void
    {
        $client = new MockHttpClient(function (string $method, string $url, array $options) {
            self::assertSame('gloss-123', json_decode($options['body'], true)['glossary_id']);

            return new MockResponse(json_encode(['translations' => [['text' => 'Outing']]]));
        });
        $translator = new DeeplTranslator($client, new NullLogger(), 'abc:fx', 'gloss-123', 'EN-GB');

        self::assertTrue($translator->usesGlossary());
        self::assertSame(['Outing'], $translator->translate(['Sortie'], false));
        self::assertFalse($this->translator($client)->usesGlossary());
    }
}
