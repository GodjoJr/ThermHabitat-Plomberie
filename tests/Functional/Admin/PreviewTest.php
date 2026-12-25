<?php

namespace App\Tests\Functional\Admin;

use App\Entity\ContentRevision;
use App\Entity\Project;
use App\Entity\SiteSettings;
use App\Entity\Trade;
use App\Entity\User;
use App\Tests\Support\AdminTestCase;
use App\Tests\Support\Content;

final class PreviewTest extends AdminTestCase
{
    /** @param array<string, mixed> $changes */
    private function preview(string $url, string $entity, array $changes): void
    {
        $form = $this->client->request('GET', $url)->selectButton('Enregistrer')->form();
        $values = $form->getPhpValues();
        $values[$entity] = array_replace($values[$entity], $changes);
        $this->client->request('POST', $form->getUri(), $values + ['preview' => '1']);
    }

    public function testPreviewShowsUnsavedTextAndChangesNothing(): void
    {
        $this->loginAs(User::ROLE_ARTISAN);
        $trade = self::em()->getRepository(Trade::class)->findOneBy(['slug' => 'chauffage']) ?? self::fail();
        $sections = $trade->sections->count();
        $revisions = self::em()->getRepository(ContentRevision::class)->count();
        $this->preview("/gestion/metiers/$trade->id/modifier", 'Trade', ['title' => 'Titre à essayer', 'sections' => [['title' => 'Partie unique', 'body' => '<p>Essai</p>', 'position' => '0']]]);

        self::assertResponseIsSuccessful();
        self::assertSelectorTextContains('h1', 'Titre à essayer');
        self::assertSelectorTextContains('.preview', 'non publié');
        self::assertSelectorTextContains('main', 'Partie unique');
        self::assertResponseHeaderSame('X-Robots-Tag', 'noindex, nofollow');
        self::assertStringContainsString('no-store', (string) $this->client->getResponse()->headers->get('Cache-Control'));

        self::em()->clear();
        $trade = self::em()->getRepository(Trade::class)->findOneBy(['slug' => 'chauffage']) ?? self::fail();
        self::assertNotSame('Titre à essayer', $trade->title);
        self::assertCount($sections, $trade->sections);
        self::assertSame($revisions, self::em()->getRepository(ContentRevision::class)->count());
    }

    public function testPreviewWorksForNewContent(): void
    {
        $this->loginAs(User::ROLE_ARTISAN);
        $media = Content::media(self::getContainer());
        $trade = self::em()->getRepository(Trade::class)->findOneBy(['slug' => 'salle-de-bain'])?->id;
        $this->preview('/gestion/chantiers/ajouter', 'Project', ['trade' => $trade, 'town' => 'Volvic', 'photos' => [['media' => (string) $media->id]]]);
        self::assertResponseIsSuccessful();
        self::assertSelectorTextContains('h1', 'Salle de bain à Volvic');
        self::assertSame(0, self::em()->getRepository(Project::class)->count());
    }

    public function testInvalidFormShowsErrorsInsteadOfPreview(): void
    {
        $this->loginAs(User::ROLE_ARTISAN);
        $id = self::em()->getRepository(Trade::class)->findOneBy(['slug' => 'chauffage'])?->id;
        $this->preview("/gestion/metiers/$id/modifier", 'Trade', ['title' => '']);
        self::assertResponseStatusCodeSame(422);
        self::assertSelectorNotExists('.preview');
    }

    public function testThemePreviewKeepsCurrentTheme(): void
    {
        $this->client->request('GET', '/gestion/couleurs/apercu/sapin');
        self::assertResponseRedirects();
        $this->loginAs(User::ROLE_ADMIN);
        $this->client->request('GET', '/gestion/couleurs/apercu/sapin');
        self::assertSelectorExists('html[data-theme=sapin]');
        self::assertSame('eau', self::em()->getRepository(SiteSettings::class)->findOneBy([])?->theme->value);
        $this->client->request('GET', '/');
        self::assertSelectorExists('html[data-theme=eau]');
    }

    public function testOldVersionCanBePreviewed(): void
    {
        $this->loginAs(User::ROLE_ARTISAN);
        $trade = self::em()->getRepository(Trade::class)->findOneBy(['slug' => 'chauffage']) ?? self::fail();
        $revision = self::em()->getRepository(ContentRevision::class)->findOneBy(['contentClass' => 'Trade', 'contentId' => $trade->id]) ?? self::fail();
        $title = $trade->title;
        $trade->title = 'Titre récent';
        self::em()->flush();
        $this->client->request('GET', "/gestion/versions/$revision->id/apercu");
        self::assertSelectorTextContains('h1', (string) $title);
        self::em()->clear();
        self::assertSame('Titre récent', self::em()->find(Trade::class, $trade->id)?->title);
    }
}
