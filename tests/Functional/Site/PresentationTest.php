<?php

namespace App\Tests\Functional\Site;

use App\Demo\DemoLoader;
use App\Entity\Presentation;
use App\Entity\User;
use App\Enum\MediaOrigin;
use App\Tests\Support\AdminTestCase;
use App\Tests\Support\Content;

final class PresentationTest extends AdminTestCase
{
    private function about(): Presentation
    {
        self::em()->clear();

        return self::em()->getRepository(Presentation::class)->findOneBy([]) ?? self::fail();
    }

    /** @param array<string, string|bool> $values */
    private function save(array $values): void
    {
        $this->client->request('GET', '/gestion/presentation/'.$this->about()->id.'/modifier');
        $this->client->submitForm('Enregistrer', $values);
    }

    public function testHiddenUntilPublished(): void
    {
        $this->client->request('GET', '/a-propos');
        self::assertResponseStatusCodeSame(404);
        $crawler = $this->client->request('GET', '/');
        self::assertCount(0, $crawler->filter('#presentation'));
        self::assertStringNotContainsString('À propos', $crawler->filter('header')->text());
    }

    public function testArtisanPresentsHimselfEverywhere(): void
    {
        $this->loginAs(User::ROLE_ARTISAN);
        $this->save(['Presentation[published]' => true]);
        self::assertResponseStatusCodeSame(422);

        $this->save(['Presentation[firstName]' => 'Camille', 'Presentation[summary]' => 'Bonjour, je répare.', 'Presentation[qualifications]' => "Assurance A\n\nLabel B", 'Presentation[published]' => true]);
        self::assertResponseRedirects();
        foreach (['/', '/contact'] as $url) {
            self::assertStringContainsString('Camille, artisan plombier', $this->client->request('GET', $url)->filter('#presentation')->text(), $url);
        }
        $crawler = $this->client->request('GET', '/a-propos');
        self::assertResponseIsSuccessful();
        self::assertSelectorCount(1, 'h1');
        self::assertCount(1, $crawler->filter('svg.portrait'), 'Dessin en attendant la photo');
        self::assertStringContainsString('Label B', $crawler->filter('main')->text());
        self::assertSelectorNotExists('.demo');
        self::assertStringContainsString('"employee"', $crawler->filter('script[type="application/ld+json"]')->text());
        $this->client->request('GET', '/sitemap.xml');
        self::assertStringContainsString('/a-propos<', (string) $this->client->getResponse()->getContent());
    }

    public function testStockPhotoIsRefused(): void
    {
        $this->loginAs(User::ROLE_ARTISAN);
        $media = Content::media(self::getContainer(), 'Inconnu', MediaOrigin::FreeLicense);
        $this->save(['Presentation[image]' => (string) $media->id]);
        self::assertResponseStatusCodeSame(422);
        self::assertStringContainsString('vraie photo de vous', $this->client->getCrawler()->text());
    }

    public function testExampleIsLabelledAndNeverReplacesRealText(): void
    {
        $loader = self::getContainer()->get(DemoLoader::class);
        $loader->load();
        $crawler = $this->client->request('GET', '/a-propos');
        self::assertSame('Exemple', $crawler->filter('.page-top .demo')->text());
        self::assertStringNotContainsString('"employee"', $crawler->filter('script[type="application/ld+json"]')->text());
        $this->loginAs(User::ROLE_ARTISAN);
        $this->save(['Presentation[firstName]' => 'Camille']);
        self::assertTrue($this->about()->isDemo, 'Le reste du texte est encore un exemple.');
        self::getContainer()->get(DemoLoader::class)->load();
        self::assertSame('Camille', $this->about()->firstName, 'Relancer la démonstration garde ce qui est vrai.');
        self::getContainer()->get(DemoLoader::class)->load();
        $this->save(['Presentation[summary]' => 'Vrai texte', 'Presentation[body]' => '<p>Vraie histoire</p>', 'Presentation[qualifications]' => '']);
        self::assertFalse($this->about()->isDemo, 'Rempli en deux fois : il ne reste rien de fictif.');
        self::getContainer()->get(DemoLoader::class)->load();
        self::assertSame(['Camille', 'Vrai texte'], [$this->about()->firstName, $this->about()->summary]);
    }
}
