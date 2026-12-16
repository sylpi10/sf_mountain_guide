<?php

namespace App\Tests\Unit\Entity;

use App\Entity\Discipline;
use App\Entity\Outing;
use PHPUnit\Framework\TestCase;

class FocalPointTest extends TestCase
{
    public function testCenteredByDefaultWithoutCssPosition(): void
    {
        $outing = new Outing();

        self::assertSame(50, $outing->getImageFocusX());
        self::assertSame(50, $outing->getImageFocusY());
        // centre = comportement par défaut du navigateur : pas d'attribut style
        self::assertNull($outing->getImagePosition());
    }

    public function testPositionIsClampedAndEmptyMeansCenter(): void
    {
        $outing = new Outing()->setImageFocusX(130)->setImageFocusY(-5);
        self::assertSame('100% 0%', $outing->getImagePosition());

        // champ vidé dans l'admin
        $outing->setImageFocusX(null)->setImageFocusY(null);
        self::assertNull($outing->getImagePosition());
    }

    public function testDisciplineThumbnailAndBannerAreIndependent(): void
    {
        $discipline = new Discipline()->setImageFocusX(20)->setImageDetailFocusY(80);

        self::assertSame('20% 50%', $discipline->getImagePosition());
        self::assertSame('50% 80%', $discipline->getImageDetailPosition());
    }
}
