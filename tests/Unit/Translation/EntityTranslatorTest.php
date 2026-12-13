<?php

namespace App\Tests\Unit\Translation;

use App\Entity\Blog;
use App\Entity\Outing;
use App\Translation\EntityTranslator;
use App\Translation\MachineTranslator;
use PHPUnit\Framework\TestCase;

class EntityTranslatorTest extends TestCase
{
    /** @var list<array{texts: list<string>, html: bool}> */
    private array $calls = [];

    private function translator(): EntityTranslator
    {
        $fake = new class($this->calls) implements MachineTranslator {
            public function __construct(private array &$calls)
            {
            }

            public function translate(array $texts, bool $html): array
            {
                $this->calls[] = ['texts' => $texts, 'html' => $html];

                return array_map(fn (string $text) => 'EN:'.$text, $texts);
            }

            public function usesGlossary(): bool
            {
                return true;
            }
        };

        return new EntityTranslator($fake);
    }

    public function testFieldsAreMappedToTheirEnglishProperty(): void
    {
        $result = $this->translator()->translate('outing', [
            'title' => 'Découverte du ski de rando',
            'content' => '<p>Une belle journée</p>',
        ]);

        self::assertEqualsCanonicalizing([
            'titleEn' => 'EN:Découverte du ski de rando',
            'contentEn' => 'EN:<p>Une belle journée</p>',
        ], $result['translations']);
    }

    public function testHtmlAndPlainTextAreSentSeparately(): void
    {
        $this->translator()->translate('outing', ['title' => 'Titre', 'content' => '<p>Texte</p>']);

        self::assertCount(2, $this->calls);
        self::assertSame(['texts' => ['<p>Texte</p>'], 'html' => true], $this->calls[0]);
        self::assertSame(['texts' => ['Titre'], 'html' => false], $this->calls[1]);
    }

    public function testUnknownAndEmptyFieldsAreIgnored(): void
    {
        $result = $this->translator()->translate('outing', [
            'password' => 'secret',
            'teaser' => '   ',
            'content' => '<p></p>',
            'duration' => 'Journée',
        ]);

        self::assertSame(['durationEn' => 'EN:Journée'], $result['translations']);
    }

    public function testListsKeepOneItemPerLine(): void
    {
        $result = $this->translator()->translate('outing', ['equipmentToBring' => "Gants\r\n\r\nBonnet  \nLunettes"]);

        self::assertSame("EN:Gants\n\nEN:Bonnet\nEN:Lunettes", $result['translations']['equipmentToBringEn']);
        self::assertSame(['Gants', 'Bonnet', 'Lunettes'], $this->calls[0]['texts']);
    }

    public function testTooLongTranslationRaisesAWarning(): void
    {
        $result = $this->translator()->translate('outing', ['seoTitle' => str_repeat('a', 68)]);

        self::assertArrayHasKey('seoTitleEn', $result['warnings']);
    }

    public function testTitleOfAPublishedPageWithAnEnglishTitleIsNotReplaced(): void
    {
        $outing = new Outing()->setIsPublished(true)->setTitleEn('Ski touring discovery');

        $result = $this->translator()->translate('outing', ['title' => 'Nouveau titre', 'duration' => 'Journée'], $outing);

        self::assertArrayNotHasKey('titleEn', $result['translations']);
        self::assertArrayHasKey('titleEn', $result['skipped']);
        self::assertArrayHasKey('durationEn', $result['translations']);
    }

    public function testTitleIsTranslatedWhenThePageIsNotLiveOrHasNoEnglishTitle(): void
    {
        $draft = new Outing()->setIsPublished(false)->setTitleEn('Old title');
        $noEnglishTitle = new Outing()->setIsPublished(true);

        self::assertArrayHasKey('titleEn', $this->translator()->translate('outing', ['title' => 'Titre'], $draft)['translations']);
        self::assertArrayHasKey('titleEn', $this->translator()->translate('outing', ['title' => 'Titre'], $noEnglishTitle)['translations']);
    }

    public function testBlogPostIsAlwaysConsideredLive(): void
    {
        $post = new Blog()->setEnglishTitle('Existing title');

        $result = $this->translator()->translate('blog', ['title' => 'Titre'], $post);

        self::assertArrayHasKey('englishTitle', $result['skipped']);
    }
}
