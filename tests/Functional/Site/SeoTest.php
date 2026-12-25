<?php

namespace App\Tests\Functional\Site;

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

    public function testSiteIsHiddenUntilLaunch(): void
    {
        $this->client->request('GET', '/robots.txt');
        self::assertStringContainsString("Disallow: /\n", (string) $this->client->getResponse()->getContent());
        self::assertResponseHeaderSame('X-Robots-Tag', 'noindex, nofollow');
    }
}
