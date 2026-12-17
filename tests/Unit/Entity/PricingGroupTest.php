<?php

namespace App\Tests\Unit\Entity;

use App\Entity\Outing;
use App\Entity\PricingGroup;
use App\Entity\PricingLine;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

class PricingGroupTest extends TestCase
{
    public static function amounts(): iterable
    {
        yield ['430€', 430];
        yield ['400€/j', 400];
        yield ['430€/jour', 430];
        yield ['à partir de 1350€', 1350];
        yield ['1 350 €', 1350];
        yield ["1\u{202F}350 €", 1350];
        yield ['1.350 €', 1350];
        yield ['€400/day', 400];
        yield ['sur devis', null];
        yield ['', null];
        yield [null, null];
    }

    #[DataProvider('amounts')]
    public function testParseAmount(?string $price, ?int $expected): void
    {
        self::assertSame($expected, PricingGroup::parseAmount($price));
    }

    public function testMinPriceIgnoresLinesWithoutAmount(): void
    {
        $group = new PricingGroup();
        self::assertNull($group->getMinPrice());

        $group->addLine(new PricingLine()->setLabel('Secteur Glacier Blanc'));
        $group->addLine(new PricingLine()->setPrice('sur devis'));
        self::assertNull($group->getMinPrice());

        $group->addLine(new PricingLine()->setLabel('Voie normale')->setPrice('1200€'));
        $group->addLine(new PricingLine()->setLabel('Arête')->setPrice('à partir de 960€'));
        self::assertSame(960, $group->getMinPrice());
    }

    public function testOutingFromPriceComesFromPricingGroupWhenSet(): void
    {
        $outing = new Outing()->setPrice(500);
        self::assertSame(500, $outing->getFromPrice());

        $group = new PricingGroup();
        $group->addLine(new PricingLine()->setPrice('430€/j'));
        $outing->setPricingGroup($group);
        self::assertSame(430, $outing->getFromPrice());

        // bloc sans montant : « Sur devis », même si un prix avait été saisi à la main
        $outing->setPricingGroup(new PricingGroup());
        self::assertNull($outing->getFromPrice());
    }
}
