<?php

namespace App\Tests\Functional\Site;

use App\Audience\VisitCounter;
use App\Entity\DailyCount;
use App\Entity\User;
use App\Tests\Support\AdminTestCase;

final class AudienceTest extends AdminTestCase
{
    private function hit(string $action, string $page, string $origin = 'http://localhost'): void
    {
        $this->client->request('POST', '/mesure', ['action' => $action, 'page' => $page], server: ['HTTP_ORIGIN' => $origin]);
        self::assertResponseStatusCodeSame(204);
        self::assertSame([], $this->client->getResponse()->headers->getCookies(), 'Aucun cookie.');
    }

    public function testCountsWithoutKeepingAnythingAboutTheVisitor(): void
    {
        $this->hit('vue', '/chauffage');
        $this->hit('vue', '/chauffage');
        $this->hit('appel', '/');
        self::assertSame(['vue' => 2, 'appel' => 1, 'estimation' => 0, 'demande' => 0], self::getContainer()->get(VisitCounter::class)->totals());
        self::assertSame(['id', 'day', 'event', 'path', 'total'], self::em()->getClassMetadata(DailyCount::class)->getFieldNames());
    }

    public function testIgnoresUnknownPagesActionsAndForeignSites(): void
    {
        $this->hit('vue', '/inventee');
        $this->hit('demande', '/');
        $this->hit('n’importe quoi', '/');
        $this->hit('vue', '/', 'https://ailleurs.example');
        self::assertSame(0, self::em()->getRepository(DailyCount::class)->count());
    }

    public function testArtisanSeesResultsAndIsNotCounted(): void
    {
        $this->hit('vue', '/chauffage');
        $this->loginAs(User::ROLE_ARTISAN);
        $this->client->request('POST', '/mesure', ['action' => 'vue', 'page' => '/'], server: ['HTTP_ORIGIN' => 'http://localhost']);
        self::assertSame(1, self::getContainer()->get(VisitCounter::class)->totals()['vue']);
        self::assertStringContainsString('Chauffage', $this->client->request('GET', '/gestion/resultats')->filter('tbody')->text());
        self::assertStringContainsString('1 page vue', $this->client->request('GET', '/gestion')->filter('.month')->text());
    }

    public function testCallBarLeadsToAForm(): void
    {
        foreach (['/', '/chauffage', '/plombier-issoire', '/estimation', '/contact'] as $url) {
            $crawler = $this->client->request('GET', $url);
            self::assertSame('#devis', $crawler->filter('.call-bar-quote')->attr('href'), $url);
            self::assertCount(1, $crawler->filter('#devis'), $url);
        }
        self::assertSame('/contact#devis', $this->client->request('GET', '/zone-intervention')->filter('.call-bar-quote')->attr('href'));
    }

    public function testSharingImageAndPhoneIconExist(): void
    {
        $crawler = $this->client->request('GET', '/');
        $files = [(string) parse_url((string) $crawler->filter('meta[property="og:image"]')->attr('content'), \PHP_URL_PATH), (string) $crawler->filter('link[rel=apple-touch-icon]')->attr('href')];
        self::assertStringContainsString('partage', $files[0]);
        self::assertStringContainsString('icone-eau', $files[1]);
        self::assertSame('#f3f6fa', $crawler->filter('meta[name=theme-color]')->attr('content'));
    }
}
