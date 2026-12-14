<?php

namespace App\Tests\Unit\Entity;

use App\Entity\Faq;
use App\Entity\FaqCategory;
use PHPUnit\Framework\TestCase;

class FaqTest extends TestCase
{
    public function testEnglishFallsBackToFrenchWhenEmpty(): void
    {
        $faq = new Faq()->setQuestion('Quel niveau ?')->setAnswer('<p>Débutant accepté.</p>');

        self::assertSame('Quel niveau ?', $faq->getQuestionFor('en'));
        self::assertSame('<p>Débutant accepté.</p>', $faq->getAnswerFor('en'));

        // l'éditeur riche enregistre un paragraphe vide quand on efface le texte
        $faq->setAnswerEn('<p>&nbsp;</p>');
        self::assertSame('<p>Débutant accepté.</p>', $faq->getAnswerFor('en'));
    }

    public function testEnglishIsUsedWhenFilled(): void
    {
        $faq = new Faq()
            ->setQuestion('Quel niveau ?')->setQuestionEn('What level?')
            ->setAnswer('<p>Débutant accepté.</p>')->setAnswerEn('<p>Beginners welcome.</p>');

        self::assertSame('What level?', $faq->getQuestionFor('en'));
        self::assertSame('<p>Beginners welcome.</p>', $faq->getAnswerFor('en'));
        self::assertSame('Quel niveau ?', $faq->getQuestionFor('fr'));
        self::assertSame('<p>Débutant accepté.</p>', $faq->getAnswerFor('fr'));
    }

    public function testCategoryNameFallsBackToFrench(): void
    {
        $category = new FaqCategory()->setName('Matériel');
        self::assertSame('Matériel', $category->getName('en'));

        $category->setNameEn('Equipment');
        self::assertSame('Equipment', $category->getName('en'));
        self::assertSame('Matériel', $category->getName('fr'));
    }
}
