<?php

namespace App\Tests\Functional\Admin;

use App\Entity\HomeContent;
use App\Entity\Page;
use App\Entity\SiteSettings;
use App\Entity\Trade;
use App\Entity\User;
use App\Enum\PageKey;
use App\Tests\Support\AdminTestCase;
use App\Tests\Support\Content;
use PHPUnit\Framework\Attributes\DataProvider;

final class PermissionTest extends AdminTestCase
{
    /** @return iterable<string, array{string, bool}> adresse, ouverte à l'artisan */
    public static function screens(): iterable
    {
        foreach (['', '/prix', '/chantiers', '/chantiers/ajouter', '/avis', '/avis/ajouter', '/metiers', '/villes', '/pages', '/images', '/images-a-choisir'] as $path) {
            yield "/gestion$path" => ["/gestion$path", true];
        }
        foreach (['/couleurs', '/reglages', '/utilisateurs', '/utilisateurs/ajouter', '/interventions', '/interventions/ajouter', '/tarifs-depannage', '/metiers/ajouter', '/villes/ajouter'] as $path) {
            yield "/gestion$path" => ["/gestion$path", false];
        }
    }

    #[DataProvider('screens')]
    public function testScreen(string $url, bool $artisan): void
    {
        Content::initialize(self::getContainer());
        $user = $this->loginAs(User::ROLE_ARTISAN);
        $this->client->request('GET', $url);
        $artisan ? self::assertResponseIsSuccessful() : self::assertResponseStatusCodeSame(403);

        $this->client->loginUser(self::createUser(User::ROLE_ADMIN, 'JBSWY3DPEHPK3PXP', 'admin@example.test'));
        $this->client->followRedirects();
        $this->client->request('GET', $url);
        self::assertResponseIsSuccessful();
    }

    public function testArtisanEditsTextsButNotLegalPages(): void
    {
        Content::initialize(self::getContainer());
        $this->loginAs(User::ROLE_ARTISAN);
        $id = static fn (string $class, array $by = []) => self::em()->getRepository($class)->findOneBy($by)->id ?? self::fail($class);

        foreach (['accueil' => $id(HomeContent::class), 'metiers' => $id(Trade::class), 'pages' => $id(Page::class, ['key' => PageKey::Contact])] as $path => $entityId) {
            $crawler = $this->client->request('GET', "/gestion/$path/$entityId/modifier");
            self::assertResponseIsSuccessful($path);
            self::assertStringNotContainsString('Titre pour Google', $crawler->text());
            self::assertStringNotContainsString('Adresse de la page', $crawler->text());
        }
        foreach ([PageKey::Legal, PageKey::Privacy] as $key) {
            $legal = $id(Page::class, ['key' => $key]);
            $this->client->request('GET', "/gestion/pages/$legal/modifier");
            self::assertResponseStatusCodeSame(403);
            $this->client->request('GET', "/gestion/versions/Page/$legal");
            self::assertResponseStatusCodeSame(403);
        }
        $this->client->request('GET', '/gestion/reglages/'.$id(SiteSettings::class).'/modifier');
        self::assertResponseStatusCodeSame(403);
        self::assertStringNotContainsString('Mentions légales', $this->client->request('GET', '/gestion/pages')->text());
    }

    public function testArtisanHomeShowsSimpleActions(): void
    {
        $this->loginAs(User::ROLE_ARTISAN);
        $text = $this->client->request('GET', '/gestion')->filter('.big-actions')->text();
        self::assertStringContainsString('Ajouter un chantier', $text);
        self::assertStringContainsString('Modifier mes prix', $text);
        self::assertStringNotContainsString('Réglages', $this->client->getCrawler()->text());
    }

    public function testThemeChangeIsSavedForWholeSite(): void
    {
        $this->loginAs(User::ROLE_ADMIN);
        $crawler = $this->client->request('GET', '/gestion/couleurs');
        $this->client->submit($crawler->filter('.theme-sapin button')->form());
        self::assertResponseRedirects();
        self::assertSame('sapin', self::em()->getRepository(SiteSettings::class)->findOneBy([])?->theme->value);
        $this->client->submit($this->client->request('GET', '/gestion/couleurs')->filter('.style-coude button')->form());
        $crawler = $this->client->request('GET', '/');
        self::assertSame(['sapin', 'coude'], [$crawler->filter('html')->attr('data-theme'), $crawler->filter('html')->attr('data-buttons')]);
        $this->client->request('GET', '/gestion/couleurs/boutons/eau');
        self::assertSelectorExists('html[data-buttons=eau]');
    }
}
