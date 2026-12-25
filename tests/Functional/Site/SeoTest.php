<?php

namespace App\Tests\Functional\Site;

use App\Demo\DemoLoader;
use App\Entity\City;
use App\Entity\Redirect;
use App\Entity\Trade;
use App\Tests\Support\AdminTestCase;

final class SeoTest extends AdminTestCase
{
    public function testSitemapListsOnlyPublishedPages(): void
    {
        $city = self::em()->getRepository(City::class)->findOneBy(['slug' => 'issoire']) ?? self::fail();
        $city->published = false;
        self::em()->flush();
        $this->client->request('GET', '/sitemap.xml');
        self::assertResponseIsSuccessful();
        $urls = array_map(strval(...), simplexml_load_string((string) $this->client->getResponse()->getContent())->xpath('//*[local-name()="loc"]') ?: []);
        self::assertContains('http://localhost/', $urls);
        self::assertContains('http://localhost/plombier-beaumont', $urls);
        self::assertNotContains('http://localhost/plombier-issoire', $urls);
        self::assertNotContains('http://localhost/realisations', $urls);
        foreach ($urls as $url) {
            $this->client->request('GET', $url);
            self::assertResponseIsSuccessful($url);
        }
    }

    public function testChangedSlugRedirectsInOneStep(): void
    {
        $trade = self::em()->getRepository(Trade::class)->findOneBy(['slug' => 'chauffage']) ?? self::fail();
        foreach (['chauffagiste', 'chauffage-radiateurs'] as $slug) {
            $trade->slug = $slug;
            self::em()->flush();
        }
        foreach (['/chauffage', '/chauffagiste'] as $old) {
            $this->client->request('GET', $old);
            self::assertResponseRedirects('/chauffage-radiateurs', 301);
        }
        // Une adresse réutilisée redevient une vraie page.
        $trade = self::em()->find(Trade::class, $trade->id) ?? self::fail();
        $trade->slug = 'chauffage';
        self::em()->flush();
        $this->client->request('GET', '/chauffage');
        self::assertResponseIsSuccessful();
        self::assertNull(self::em()->getRepository(Redirect::class)->findOneBy(['fromPath' => '/chauffage']));
        $this->client->request('GET', '/chauffage-radiateurs');
        self::assertResponseRedirects('/chauffage', 301);
    }

    public function testSitemapDatesFollowRealChanges(): void
    {
        $this->client->request('GET', '/sitemap.xml');
        self::assertMatchesRegularExpression('#/chauffage</loc><lastmod>\d{4}-\d\d-\d\d</lastmod>#', (string) $this->client->getResponse()->getContent());
    }

    public function testFrontControllerAddressRedirects(): void
    {
        $this->client->request('GET', 'http://localhost/index.php/contact?a=1', server: ['SCRIPT_NAME' => '/index.php', 'SCRIPT_FILENAME' => 'index.php']);
        self::assertResponseRedirects('/contact?a=1', 301);
    }

    public function testExamplesStayOutOfGoogle(): void
    {
        self::getContainer()->get(DemoLoader::class)->load();
        $this->client->request('GET', '/sitemap.xml');
        self::assertStringNotContainsString('exemple-', (string) $this->client->getResponse()->getContent());
        self::assertSame('noindex', $this->client->request('GET', '/realisations/exemple-salle-de-bain-a-beaumont')->filter('meta[name=robots]')->attr('content'));
        foreach (['/a-propos', '/realisations/exemple-salle-de-bain-a-beaumont'] as $url) {
            self::assertLessThanOrEqual(155, mb_strlen((string) $this->client->request('GET', $url)->filter('meta[name=description]')->attr('content')), $url);
        }
    }

    public function testSiteIsHiddenUntilLaunch(): void
    {
        $this->client->request('GET', '/robots.txt');
        self::assertStringContainsString("Disallow: /\n", (string) $this->client->getResponse()->getContent());
        self::assertResponseHeaderSame('X-Robots-Tag', 'noindex, nofollow');
    }
}
