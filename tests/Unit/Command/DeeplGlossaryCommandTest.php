<?php

namespace App\Tests\Unit\Command;

use App\Command\DeeplGlossaryCommand;
use PHPUnit\Framework\TestCase;

class DeeplGlossaryCommandTest extends TestCase
{
    public function testParsesEntriesAndIgnoresCommentsAndBlankLines(): void
    {
        $errors = [];
        $entries = DeeplGlossaryCommand::parse("# commentaire\n\nsortie\touting\r\n ski de rando \t ski touring \n", $errors);

        self::assertSame([], $errors);
        self::assertSame(['sortie' => 'outing', 'ski de rando' => 'ski touring'], $entries);
    }

    public function testRejectsDuplicatesMissingTabsAndEmptyTerms(): void
    {
        $errors = [];
        DeeplGlossaryCommand::parse("sortie\touting\nSortie\ttrip\nrefuge mountain hut\npelle\t \n", $errors);

        self::assertCount(3, $errors);
        self::assertStringContainsString('ligne 2', $errors[0]);
        self::assertStringContainsString('ligne 3', $errors[1]);
        self::assertStringContainsString('ligne 4', $errors[2]);
    }

    public function testTheProjectGlossaryIsValid(): void
    {
        $errors = [];
        $entries = DeeplGlossaryCommand::parse(file_get_contents(__DIR__.'/../../../config/deepl/glossary-fr-en.tsv'), $errors);

        self::assertSame([], $errors);
        self::assertSame('outing', $entries['sortie']);
    }
}
