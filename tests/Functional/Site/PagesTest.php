<?php

namespace App\Tests\Functional\Site;

use App\Content\SiteContent;
use App\Entity\City;
use App\Entity\EmergencyRate;
use App\Entity\Intervention;
use App\Entity\Project;
use App\Entity\ProjectPhoto;
use App\Entity\SiteSettings;
use App\Entity\Trade;
use App\Enum\Theme;
use App\Tests\Support\AdminTestCase;
use App\Tests\Support\Content;
use PHPUnit\Framework\Attributes\DataProvider;

final class PagesTest extends AdminTestCase
{
    /** @return iterable<string, array{string}> */
    public static function pages(): iterable
    {
        foreach (['/', '/depannage-plomberie', '/salle-de-bain', '/chauffage', '/chauffe-eau', '/estimation', '/zone-intervention', '/plombier-cournon-d-auvergne', '/plombier-chamalieres', '/plombier-beaumont', '/plombier-issoire', '/contact', '/mentions-legales', '/confidentialite'] as $url) {
            yield $url => [$url];
        }
    }

    #[DataProvider('pages')]
    public function testPageIsComplete(string $url): void
    {
        $settings = self::em()->getRepository(SiteSettings::class)->findOneBy([]) ?? self::fail();
        $settings->legalAddress = '1 rue de l’Essai, 63000 Ville';
        self::em()->flush();
        $crawler = $this->client->request('GET', $url);
        self::assertResponseIsSuccessful();
        self::assertSelectorCount(1, 'h1');
        $html = (string) $this->client->getResponse()->getContent();
        self::assertSame('/mentions-legales' === $url, str_contains($html, 'rue de l’Essai'), 'Adresse légale');
        self::assertStringNotContainsString('[À CONFIRMER]', $html);
        self::assertStringNotContainsString('streetAddress', $html);
        self::assertStringNotContainsString('postalCode', $html);
        self::assertStringNotContainsString('aggregateRating', $html);

        // Aucun fichier chargé depuis un autre site
        $loaded = [...$crawler->filter('script[src], img')->extract(['src']), ...$crawler->filter('link[rel=stylesheet], link[rel=preload], link[rel=icon]')->extract(['href'])];
        self::assertSame([], array_filter($loaded, static fn (string $src) => str_starts_with($src, 'http') || str_starts_with($src, '//')));
        self::assertSelectorNotExists('[style]');

        $data = json_decode($crawler->filter('script[type="application/ld+json"]')->text(), true, flags: \JSON_THROW_ON_ERROR);
        self::assertSame('Plumber', $data['@graph'][0]['@type']);
        self::assertContains(['@type' => 'City', 'name' => 'Clermont-Ferrand'], $data['@graph'][0]['areaServed']);
    }

    public function testTitlesAndDescriptionsAreUniqueAndShortEnough(): void
    {
        $seen = ['title' => [], 'description' => []];
        foreach (self::pages() as [$url]) {
            $crawler = $this->client->request('GET', $url);
            $seen['title'][$url] = $crawler->filter('title')->text();
            $seen['description'][$url] = (string) $crawler->filter('meta[name=description]')->attr('content');
        }
        foreach (['title' => 60, 'description' => 155] as $kind => $max) {
            self::assertSame($seen[$kind], array_unique($seen[$kind]));
            foreach ($seen[$kind] as $url => $text) {
                self::assertNotSame('', $text, $url);
                self::assertLessThanOrEqual($max, mb_strlen($text), "$url : $text");
            }
        }
    }

    public function testCanonicalIgnoresQueryString(): void
    {
        self::assertSame('http://localhost/chauffage', $this->client->request('GET', '/chauffage?utm=x')->filter('link[rel=canonical]')->attr('href'));
    }

    public function testThemeAppliesToPageAndIcon(): void
    {
        $settings = self::em()->getRepository(SiteSettings::class)->findOneBy([]) ?? self::fail();
        $settings->theme = Theme::Sapin;
        self::em()->flush();
        self::assertSame('sapin', $this->client->request('GET', '/')->filter('html')->attr('data-theme'));
        $this->client->request('GET', '/icone.svg');
        self::assertStringContainsString('#113a35', (string) $this->client->getResponse()->getContent());
    }

    public function testDrawingFollowsSections(): void
    {
        foreach (['depannage-plomberie' => 4, 'salle-de-bain' => 3, 'chauffage' => 4, 'chauffe-eau' => 2] as $slug => $count) {
            $crawler = $this->client->request('GET', "/$slug");
            self::assertCount($count, $crawler->filter('.picker a'), $slug);
            foreach ($crawler->filter('.picker a')->extract(['href', 'data-trade']) as [$href, $spot]) {
                self::assertCount(1, $crawler->filter("section$href"));
                self::assertCount(1, $crawler->filter(".scene .room[data-trade=$spot]"), $spot);
            }
        }
        $trade = self::em()->getRepository(Trade::class)->findOneBy(['slug' => 'salle-de-bain']) ?? self::fail();
        foreach ($trade->sections as $section) {
            $section->spot = null;
        }
        self::em()->flush();
        $this->client->request('GET', '/salle-de-bain');
        self::assertSelectorNotExists('.scene');
        self::assertSelectorCount(1, 'h1');
    }

    public function testUnpublishedContentReturns404(): void
    {
        $trade = self::em()->getRepository(Trade::class)->findOneBy(['slug' => 'chauffage']) ?? self::fail();
        $city = self::em()->getRepository(City::class)->findOneBy(['slug' => 'issoire']) ?? self::fail();
        $trade->published = $city->published = false;
        self::em()->flush();
        foreach (['/chauffage', '/plombier-issoire', '/realisations', '/inconnu'] as $url) {
            $this->client->request('GET', $url);
            self::assertResponseStatusCodeSame(404, $url);
        }
        self::assertStringNotContainsString('/chauffage"', $this->client->request('GET', '/')->html());
        self::assertStringContainsString('Issoire', $this->client->request('GET', '/zone-intervention')->filter('main')->text());
    }

    public function testProjectAppearsOnItsTradeAndCityPages(): void
    {
        self::assertStringNotContainsString('Réalisations', $this->client->request('GET', '/')->filter('header')->text());
        $project = new Project();
        [$project->title, $project->published] = ['Douche refaite', true];
        $project->trade = self::em()->getRepository(Trade::class)->findOneBy(['slug' => 'salle-de-bain']);
        $project->city = self::em()->getRepository(City::class)->findOneBy(['slug' => 'beaumont']);
        $photo = new ProjectPhoto();
        $photo->media = Content::media(self::getContainer());
        $project->addPhoto($photo);
        self::em()->persist($project);
        self::em()->flush();
        foreach (['/', '/salle-de-bain', '/plombier-beaumont', '/realisations'] as $url) {
            self::assertCount(1, $this->client->request('GET', $url)->filter('.card a[href="/realisations/douche-refaite"]'), $url);
        }
        self::assertCount(0, $this->client->request('GET', '/chauffage')->filter('.card'));
        $this->client->request('GET', '/realisations/douche-refaite');
        self::assertResponseIsSuccessful();
        self::assertStringContainsString('Réalisations', $this->client->request('GET', '/')->filter('header')->text());
    }

    public function testEstimatorShowsDecidedPricesOnly(): void
    {
        $repository = self::em()->getRepository(Intervention::class);
        $priced = $repository->findOneBy(['name' => 'Réparer une fuite']) ?? self::fail();
        [$priced->priceMin, $priced->priceMax, $priced->isDemo] = [90, 250, true];
        self::em()->flush();
        $text = $this->client->request('GET', '/estimation')->filter('[data-estimator]')->text();
        self::assertStringContainsString("90\u{00A0}€", $text);
        self::assertStringContainsString('prix d’exemple', $text);
        self::assertStringContainsString('Rénover toute la pièce : Sur devis', $text);
        self::assertStringNotContainsString('Remplacer un robinet', $text, 'Prix non décidé');
        self::assertStringContainsString('confirmé par un devis', $text);
    }

    public function testEmergencyRatesOnRepairAndEstimatePages(): void
    {
        $rates = self::em()->getRepository(EmergencyRate::class)->findBy([], ['position' => 'ASC']);
        [$rates[0]->amount, $rates[2]->amount] = ['55.50', '0'];
        self::em()->flush();
        foreach (['/depannage-plomberie', '/estimation'] as $url) {
            $text = $this->client->request('GET', $url)->filter('.rates')->text();
            self::assertStringContainsString("55,50\u{00A0}€ TTC", $text);
            self::assertStringContainsString('Gratuit', $text);
            self::assertStringNotContainsString('Déplacement', $text);
        }
        self::assertCount(0, $this->client->request('GET', '/chauffage')->filter('.rates'));
    }

    public function testThemeContrasts(): void
    {
        preg_match_all('/\[data-theme=(\w+)\]\{([^}]+)\}/', (string) file_get_contents(\dirname(__DIR__, 3).'/assets/styles/themes.css'), $matches, \PREG_SET_ORDER);
        self::assertCount(\count(Theme::cases()), $matches);
        foreach ($matches as [, $theme, $css]) {
            preg_match_all('/--(\w+):(#[0-9a-f]{6})/', $css, $vars);
            $c = array_combine($vars[1], $vars[2]);
            foreach ([['ink', 'bg', 4.5], ['ink', 'lit', 4.5], ['pipe', 'bg', 3.0], ['hot', 'bg', 3.0]] as [$a, $b, $min]) {
                self::assertGreaterThanOrEqual($min, $this->contrast($c[$a], $c[$b]), "$theme : $a sur $b");
            }
            self::assertGreaterThanOrEqual(4.5, $this->contrast($c['ink'], '#ffffff'), "$theme : bouton");
            self::assertGreaterThanOrEqual(3.0, $this->contrast($c['line'], '#ffffff'), "$theme : bord des champs");
        }
    }

    private function contrast(string $a, string $b): float
    {
        $luminance = static function (string $hex): float {
            [$r, $g, $b] = array_map(static function (string $v): float {
                $v = hexdec($v) / 255;

                return $v <= 0.04045 ? $v / 12.92 : (($v + 0.055) / 1.055) ** 2.4;
            }, str_split(substr($hex, 1), 2));

            return 0.2126 * $r + 0.7152 * $g + 0.0722 * $b;
        };
        $l = [$luminance($a), $luminance($b)];

        return (max($l) + 0.05) / (min($l) + 0.05);
    }

    public function testContentServiceIsUsedEverywhere(): void
    {
        self::assertCount(4, self::getContainer()->get(SiteContent::class)->trades());
    }
}
