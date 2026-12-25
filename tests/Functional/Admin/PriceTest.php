<?php

namespace App\Tests\Functional\Admin;

use App\Entity\Intervention;
use App\Entity\User;
use App\Tests\Support\AdminTestCase;
use App\Tests\Support\Content;

final class PriceTest extends AdminTestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        Content::initialize(self::getContainer());
        $this->loginAs(User::ROLE_ARTISAN);
    }

    private function intervention(string $name): Intervention
    {
        self::em()->clear();

        return self::em()->getRepository(Intervention::class)->findOneBy(['name' => $name]) ?? self::fail($name);
    }

    public function testAllPricesSavedInOneSubmit(): void
    {
        $this->client->request('GET', '/gestion/prix');
        $this->client->submitForm('Enregistrer mes prix', [
            $this->field('interventions', 0, '[priceMin]') => '90', $this->field('interventions', 0, '[priceMax]') => '250',
            $this->field('interventions', 1, '[priceMin]') => '80', $this->field('interventions', 1, '[priceMax]') => '300',
            $this->field('rates', 0, '[amount]') => '55,50',
        ]);
        self::assertResponseRedirects('/gestion/prix');
        self::assertSame([90, 250], [$this->intervention('Réparer une fuite')->priceMin, $this->intervention('Réparer une fuite')->priceMax]);
        self::assertSame(80, $this->intervention('Déboucher une évacuation')->priceMin);
    }

    public function testOneInvalidLineSavesNothing(): void
    {
        $this->client->request('GET', '/gestion/prix');
        $crawler = $this->client->submitForm('Enregistrer mes prix', [
            $this->field('interventions', 0, '[priceMin]') => '90', $this->field('interventions', 0, '[priceMax]') => '250',
            $this->field('interventions', 1, '[priceMin]') => '300', $this->field('interventions', 1, '[priceMax]') => '80',
        ]);
        self::assertResponseStatusCodeSame(422);
        self::assertStringContainsString('Le prix haut doit dépasser le prix bas.', $crawler->filter('.price-row')->eq(1)->text());
        self::assertStringNotContainsString('Le prix haut', $crawler->filter('.price-row')->eq(0)->text());
        self::assertNull($this->intervention('Réparer une fuite')->priceMin);
    }

    public function testEditingDemoPriceRemovesLabel(): void
    {
        foreach (['Réparer une fuite', 'Déboucher une évacuation'] as $name) {
            $item = $this->intervention($name);
            [$item->priceMin, $item->priceMax, $item->isDemo] = [100, 200, true];
            self::em()->flush();
        }
        $this->client->request('GET', '/gestion/prix');
        $this->client->submitForm('Enregistrer mes prix', [$this->field('interventions', 0, '[priceMin]') => '95']);
        self::assertFalse($this->intervention('Réparer une fuite')->isDemo);
        self::assertTrue($this->intervention('Déboucher une évacuation')->isDemo);

        $this->client->request('GET', '/gestion/prix');
        $this->client->submitForm('Tout enregistrer et confirmer les prix d’exemple');
        self::assertFalse($this->intervention('Déboucher une évacuation')->isDemo);
    }

    /** Nom du champ d'une ligne, repérée par son rang à l'écran. */
    private function field(string $list, int $row, string $field): string
    {
        $names = $this->client->request('GET', '/gestion/prix')->filter("input[name^='form[$list]'][name\$='$field']")->extract(['name']);

        return $names[$row];
    }
}
