<?php

namespace App\Tests\Unit\Twig;

use App\Twig\TextExtension;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

class TextExtensionTest extends TestCase
{
    public static function htmlProvider(): iterable
    {
        yield 'null' => [null, ''];
        yield 'balises retirées' => ['<p>Bonjour <strong>toi</strong></p>', 'Bonjour toi'];
        yield 'pas de mots collés entre deux blocs' => ['<h3>Vigilance</h3><p>Vous</p>', 'Vigilance Vous'];
        yield 'entités décodées' => ['L&#039;&eacute;t&eacute; &amp; l&rsquo;hiver', "L'été & l’hiver"];
        yield 'double encodage CKEditor' => ['&lt;p&gt;Caf&amp;eacute;&lt;/p&gt;', 'Café'];
        yield 'espaces et insécables fusionnés' => ["  Un\n\n deux\u{00A0}\u{00A0}trois  ", 'Un deux trois'];
    }

    #[DataProvider('htmlProvider')]
    public function testPlainText(?string $html, string $expected): void
    {
        self::assertSame($expected, new TextExtension()->plainText($html));
    }

    public static function richTextProvider(): iterable
    {
        yield 'null' => [null, 2, ''];
        yield 'niveaux conservés' => ['<h2>A</h2><h3>B</h3><h4>C</h4>', 2, '<h2>A</h2><h3>B</h3><h4>C</h4>'];
        yield 'ancien h1 passé en h2' => ['<h1>A</h1>', 2, '<h2>A</h2>'];
        yield 'décalage sans confondre les niveaux' => ['<h2>A</h2><h3>B</h3><h4>C</h4>', 3, '<h3>A</h3><h4>B</h4><h5>C</h5>'];
        yield 'titre avec attribut' => ['<h2 style="text-align:center;">A</h2>', 3, '<h3 style="text-align:center;">A</h3>'];
        yield 'hr intact' => ['<hr><p>A</p>', 3, '<hr><p>A</p>'];
        yield 'alt ajouté si absent' => ['<img src="a.webp"><img src="b.webp" alt="Pic">', 2, '<img alt="" src="a.webp"><img src="b.webp" alt="Pic">'];
    }

    #[DataProvider('richTextProvider')]
    public function testRichText(?string $html, int $topLevel, string $expected): void
    {
        self::assertSame($expected, new TextExtension()->richText($html, $topLevel));
    }

    public function testPlainTextIsTruncatedWithEllipsis(): void
    {
        $text = new TextExtension()->plainText('<p>'.str_repeat('é', 50).'</p>', 10);

        self::assertSame(str_repeat('é', 9).'…', $text);
        self::assertSame(10, mb_strlen($text));
    }
}
