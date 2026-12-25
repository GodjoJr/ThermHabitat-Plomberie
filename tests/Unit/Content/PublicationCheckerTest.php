<?php

namespace App\Tests\Unit\Content;

use App\Content\PublicationChecker;
use App\Entity\City;
use App\Entity\Intervention;
use App\Entity\Trade;
use App\Entity\TradeFaq;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use Symfony\Component\Validator\Validation;

final class PublicationCheckerTest extends TestCase
{
    public function testCityNeedsTwoHundredWords(): void
    {
        $city = new City();
        $city->intro = '<p>'.str_repeat('mot ', 99).'</p>';
        $city->body = '<h2>Titre</h2><p>'.str_repeat('mot ', 99).'</p>';
        self::assertCount(1, (new PublicationChecker())->problems($city));
        $city->body .= '<p>l’eau</p>';
        self::assertSame([], (new PublicationChecker())->problems($city));
    }

    public function testToConfirmMarkerBlocksPublication(): void
    {
        $trade = new Trade();
        $faq = new TradeFaq();
        $faq->answer = 'Oui. [À CONFIRMER]';
        $trade->addFaq($faq);
        self::assertCount(1, (new PublicationChecker())->problems($trade));
    }

    /** @return iterable<string, array{?int, ?int, bool, bool}> */
    public static function prices(): iterable
    {
        yield 'deux prix' => [100, 200, true, true];
        yield 'prix haut manquant' => [100, null, false, false];
        yield 'prix inversés' => [200, 100, false, true];
        yield 'prix égaux' => [100, 100, false, true];
        yield 'aucun prix' => [null, null, true, false];
    }

    #[DataProvider('prices')]
    public function testPriceNeedsBothBoundsInOrder(?int $min, ?int $max, bool $valid, bool $decided): void
    {
        $intervention = new Intervention();
        $intervention->name = 'Réparer une fuite';
        $intervention->trade = new Trade();
        [$intervention->priceMin, $intervention->priceMax] = [$min, $max];
        $validator = Validation::createValidatorBuilder()->enableAttributeMapping()->getValidator();
        self::assertSame($valid, 0 === \count($validator->validate($intervention)));
        self::assertSame($decided, $intervention->hasPricingDecision());
    }

    public function testQuoteOnlyIsAnExplicitChoice(): void
    {
        $intervention = new Intervention();
        self::assertFalse($intervention->hasPricingDecision());
        $intervention->quoteOnly = true;
        self::assertTrue($intervention->hasPricingDecision());
        self::assertSame('Sur devis', $intervention->priceLabel());
    }

    public function testPriceLabelUsesFrenchSpacing(): void
    {
        $intervention = new Intervention();
        [$intervention->priceMin, $intervention->priceMax] = [120, 1250];
        self::assertSame("Entre 120\u{00A0}€ et 1\u{202F}250\u{00A0}€", $intervention->priceLabel());
    }
}
