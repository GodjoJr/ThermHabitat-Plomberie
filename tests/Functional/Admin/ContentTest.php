<?php

namespace App\Tests\Functional\Admin;

use App\Entity\City;
use App\Entity\ContentRevision;
use App\Entity\Media;
use App\Entity\Project;
use App\Entity\ProjectPhoto;
use App\Entity\Trade;
use App\Entity\User;
use App\Enum\MediaOrigin;
use App\Revision\RevisionRecorder;
use App\Tests\Support\AdminTestCase;
use App\Tests\Support\Content;
use App\Tests\Support\Images;
use App\Twig\MediaExtension;
use Symfony\Component\HttpFoundation\File\UploadedFile;

final class ContentTest extends AdminTestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        Content::initialize(self::getContainer());
    }

    /**
     * @template T of object
     *
     * @param class-string<T>      $class
     * @param array<string, mixed> $by
     *
     * @return T
     */
    private function find(string $class, array $by = []): object
    {
        self::em()->clear();

        return self::em()->getRepository($class)->findOneBy($by) ?? self::fail($class);
    }

    public function testProjectSuggestsTitleAndAddress(): void
    {
        $this->loginAs(User::ROLE_ARTISAN);
        $media = Content::media(self::getContainer(), 'Une douche');
        $trade = $this->find(Trade::class, ['slug' => 'salle-de-bain'])->id;
        $city = $this->find(City::class, ['slug' => 'beaumont'])->id;
        $crawler = $this->client->request('GET', '/gestion/chantiers/ajouter');
        $form = $crawler->selectButton('Enregistrer')->form();
        $values = $form->getPhpValues();
        $values['Project']['trade'] = $trade;
        $values['Project']['city'] = $city;
        $values['Project']['published'] = '1';
        $values['Project']['photos'] = [['media' => (string) $media->id]];
        $this->client->request('POST', $form->getUri(), $values);
        self::assertResponseRedirects();
        $project = $this->find(Project::class);
        self::assertSame('Salle de bain à Beaumont', $project->title);
        self::assertSame('salle-de-bain-a-beaumont', $project->slug);
        self::assertTrue($project->published);
        self::assertCount(1, $project->photos);
    }

    public function testStockPhotoIsRefusedForRealProject(): void
    {
        $project = new Project();
        $photo = new ProjectPhoto();
        $photo->media = new Media();
        $photo->media->origin = MediaOrigin::FreeLicense;
        $project->addPhoto($photo);
        $validator = self::getContainer()->get('validator');
        self::assertStringContainsString('vos propres photos', (string) $validator->validate($photo));
        $project->isDemo = true;
        self::assertCount(0, $validator->validate($photo));
    }

    public function testPublishingIncompleteCityIsRefused(): void
    {
        $this->loginAs(User::ROLE_ADMIN);
        $city = $this->find(City::class, ['slug' => 'issoire']);
        $this->client->request('GET', "/gestion/villes/$city->id/modifier");
        $crawler = $this->client->submitForm('Enregistrer', ['City[body]' => '<p>Trop court.</p>']);
        self::assertResponseStatusCodeSame(422);
        self::assertStringContainsString('Il en faut au moins 200', $crawler->text());
        $this->client->submitForm('Enregistrer', ['City[body]' => '<p>Trop court.</p>', 'City[published]' => false]);
        self::assertResponseRedirects();
    }

    public function testRestoreBringsBackTextSectionsAndOrder(): void
    {
        $user = $this->loginAs(User::ROLE_ARTISAN);
        $trade = $this->find(Trade::class, ['slug' => 'chauffage']);
        $titles = array_map(static fn ($s) => $s->title, $trade->sections->toArray());
        $recorder = self::getContainer()->get(RevisionRecorder::class);
        $trade->intro = '<p>Erreur</p>';
        $trade->removeSection($trade->sections->first() ?: self::fail());
        self::em()->flush();
        $recorder->record($trade, self::em()->find(User::class, $user->getId()));

        $crawler = $this->client->request('GET', "/gestion/versions/Trade/$trade->id");
        self::assertSelectorCount(2, '.revision-list li');
        $this->client->submit($crawler->selectButton('Revenir à cette version')->form());
        self::assertResponseRedirects();
        $trade = $this->find(Trade::class, ['slug' => 'chauffage']);
        self::assertStringNotContainsString('Erreur', (string) $trade->intro);
        self::assertSame($titles, array_map(static fn ($s) => $s->title, $trade->sections->toArray()));

        // Le retour en arrière est lui-même une version : on peut l'annuler.
        self::assertCount(3, self::getContainer()->get(RevisionRecorder::class)->history($trade));
    }

    public function testOnlyTenPreviousVersionsAreKept(): void
    {
        $city = $this->find(City::class, ['slug' => 'beaumont']);
        $recorder = self::getContainer()->get(RevisionRecorder::class);
        for ($i = 0; $i < 14; ++$i) {
            $city->title = "Titre $i";
            self::em()->flush();
            $recorder->record($city);
        }
        $recorder->record($city);
        self::assertSame(11, self::em()->getRepository(ContentRevision::class)->count(['contentClass' => 'City', 'contentId' => $city->id]));
    }

    public function testMissingMediaIsRestoredAsEmpty(): void
    {
        $city = $this->find(City::class, ['slug' => 'beaumont']);
        $recorder = self::getContainer()->get(RevisionRecorder::class);
        $city->image = Content::media(self::getContainer());
        self::em()->flush();
        $recorder->record($city);
        $revision = $recorder->history($city)[0];
        self::em()->remove($city->image);
        $city->image = null;
        self::em()->flush();
        $recorder->apply($city, $revision);
        self::assertNull($city->image);
    }

    public function testUploadCreatesVariantsAndKeepsOriginalPrivate(): void
    {
        $this->loginAs(User::ROLE_ARTISAN);
        $token = $this->client->request('GET', '/gestion/images-a-choisir')->filter('input[name=_token]')->attr('value');
        $file = new UploadedFile(Images::jpeg(1000, 700), 'photo.jpg', test: true);
        $this->client->request('POST', '/gestion/images-a-choisir/envoyer', ['alt' => 'Un évier', '_token' => $token], ['file' => $file]);
        self::assertResponseStatusCodeSame(201);
        $media = $this->find(Media::class, ['alt' => 'Un évier']);
        self::assertSame([480, 800, 1000], $media->widths);
        $dir = self::getContainer()->getParameter('app.storage_dir').'/originals';
        self::assertFileExists("$dir/$media->token");
        self::assertStringNotContainsString('/public', $dir);

        $this->client->request('POST', '/gestion/images-a-choisir/envoyer', ['alt' => '', '_token' => $token], ['file' => new UploadedFile(Images::jpeg(100, 100), 'p.jpg', test: true)]);
        self::assertResponseStatusCodeSame(422);
        $this->client->request('POST', '/gestion/images-a-choisir/envoyer', [], []);
        self::assertStringContainsString('trop lourde', (string) $this->client->getResponse()->getContent());
    }

    public function testFreeLicenseRequiresAuthorLicenseAndSource(): void
    {
        $media = new Media();
        $media->alt = 'Radiateur';
        $media->origin = MediaOrigin::FreeLicense;
        self::assertCount(3, self::getContainer()->get('validator')->validate($media));
    }

    public function testUsedMediaCannotBeDeleted(): void
    {
        $this->loginAs(User::ROLE_ADMIN);
        $media = Content::media(self::getContainer());
        $city = $this->find(City::class, ['slug' => 'beaumont']);
        $city->image = self::em()->find(Media::class, $media->id);
        self::em()->flush();
        $this->client->request('POST', "/gestion/images/$media->id/supprimer");
        self::assertStringContainsString('Beaumont', $this->client->followRedirect()->text());
        self::assertNotNull(self::em()->find(Media::class, $media->id));
    }

    public function testRenderedPictureHasSizesAndFocus(): void
    {
        $media = Content::media(self::getContainer());
        [$media->focalX, $media->focalY] = [50, 32];
        $html = (new MediaExtension())->media($media, '50vw');
        self::assertStringContainsString('480w, ', $html);
        self::assertStringContainsString('width="900" height="600"', $html);
        self::assertStringContainsString('class="focus-5-3"', $html);
        self::assertStringContainsString('loading="lazy"', $html);
        self::assertStringNotContainsString('style=', $html);
        self::assertStringNotContainsString('loading="lazy"', (new MediaExtension())->media($media, '50vw', true));
    }
}
