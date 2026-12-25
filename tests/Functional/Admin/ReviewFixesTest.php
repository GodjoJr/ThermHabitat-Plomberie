<?php

namespace App\Tests\Functional\Admin;

use App\Command\InitializeContentCommand;
use App\Demo\DemoLoader;
use App\Entity\BusinessInfo;
use App\Entity\City;
use App\Entity\HomeContent;
use App\Entity\Intervention;
use App\Entity\Project;
use App\Entity\Trade;
use App\Entity\User;
use App\Enum\Room;
use App\Revision\RevisionRecorder;
use App\Tests\Support\AdminTestCase;
use App\Tests\Support\Content;
use Symfony\Component\Console\Tester\CommandTester;

/** Défauts trouvés à la relecture finale. */
final class ReviewFixesTest extends AdminTestCase
{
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

    public function testTwoSimilarProjectsGetDifferentAddresses(): void
    {
        $this->loginAs(User::ROLE_ARTISAN);
        $trade = $this->find(Trade::class, ['slug' => 'salle-de-bain'])->id;
        $city = $this->find(City::class, ['slug' => 'beaumont'])->id;
        foreach (['salle-de-bain-a-beaumont', 'salle-de-bain-a-beaumont-2', 'salle-de-bain-a-beaumont-3'] as $slug) {
            $media = Content::media(self::getContainer());
            $form = $this->client->request('GET', '/gestion/chantiers/ajouter')->selectButton('Enregistrer')->form();
            $values = $form->getPhpValues();
            $values['Project'] = array_replace($values['Project'], ['trade' => $trade, 'city' => $city, 'published' => '1', 'photos' => [['media' => (string) $media->id]]]);
            $this->client->request('POST', $form->getUri(), $values);
            self::assertResponseRedirects();
            $this->client->request('GET', "/realisations/$slug");
            self::assertResponseIsSuccessful();
        }
    }

    public function testEmptiedAddressIsCreatedAgain(): void
    {
        $this->loginAs(User::ROLE_ADMIN);
        $id = $this->find(City::class, ['slug' => 'issoire'])->id;
        $this->client->request('GET', "/gestion/villes/$id/modifier");
        $this->client->submitForm('Enregistrer', ['City[slug]' => '']);
        self::assertResponseRedirects();
        self::assertSame('issoire', $this->find(City::class, ['id' => $id])->slug);
    }

    public function testSavedExamplesStayLabelledUntilReplaced(): void
    {
        self::getContainer()->get(DemoLoader::class)->load();
        $this->loginAs(User::ROLE_ARTISAN);
        $id = $this->find(Project::class, ['isDemo' => true])->id;
        $this->client->request('GET', "/gestion/chantiers/$id/modifier");
        $this->client->submitForm('Enregistrer', ['Project[description]' => 'Texte changé, photos inchangées.']);
        self::assertTrue($this->find(Project::class, ['id' => $id])->isDemo);

        $id = $this->find(BusinessInfo::class)->id;
        $this->client->request('GET', "/gestion/coordonnees/$id/modifier");
        $this->client->submitForm('Enregistrer', ['BusinessInfo[notice]' => 'Congés']);
        self::assertTrue($this->find(BusinessInfo::class)->isDemo);
        $this->client->request('GET', "/gestion/coordonnees/$id/modifier");
        $this->client->submitForm('Enregistrer', ['BusinessInfo[phone]' => '04 73 00 00 00', 'BusinessInfo[hours]' => 'Sur rendez-vous']);
        self::assertFalse($this->find(BusinessInfo::class)->isDemo);

        // La page ne parle pas de vrais chantiers tant qu'il reste des exemples.
        self::assertStringNotContainsString('chantiers réels', $this->client->request('GET', '/realisations')->filter('main')->text());
    }

    public function testChangedPriceListIsNotSavedOnTheWrongRow(): void
    {
        $this->loginAs(User::ROLE_ARTISAN);
        $form = $this->client->request('GET', '/gestion/prix')->selectButton('Enregistrer mes prix')->form();
        $values = $form->getPhpValues();
        [$first, $second] = \array_slice(array_keys($values['form']['interventions']), 0, 2);
        $values['form']['interventions'][$first] = ['priceMin' => '111', 'priceMax' => '222'];
        $values['form']['interventions'][$second] = ['priceMin' => '333', 'priceMax' => '444'];

        // Ordre changé pendant que l'écran est ouvert
        $a = $this->find(Intervention::class, ['id' => $first]);
        $a->position = 99;
        self::em()->flush();
        $this->client->request('POST', '/gestion/prix', $values);
        self::assertResponseRedirects();
        self::assertSame(111, $this->find(Intervention::class, ['id' => $first])->priceMin);
        self::assertSame(333, $this->find(Intervention::class, ['id' => $second])->priceMin);

        // Une ligne a disparu
        $this->find(Intervention::class, ['id' => $first])->active = false;
        self::em()->flush();
        $values['form']['interventions'][$second]['priceMin'] = '400';
        $this->client->request('POST', '/gestion/prix', $values);
        self::assertStringContainsString('Rien n’a été enregistré', $this->client->followRedirect()->text());
        self::assertSame(333, $this->find(Intervention::class, ['id' => $second])->priceMin);
    }

    public function testInitializationRespectsAdministratorChoices(): void
    {
        $this->find(Trade::class, ['slug' => 'chauffage'])->slug = 'chauffagiste';
        self::em()->flush();
        self::em()->remove($this->find(City::class, ['slug' => 'issoire']));
        self::em()->flush();
        (new CommandTester(self::getContainer()->get(InitializeContentCommand::class)))->execute([]);
        self::em()->clear();
        self::assertSame([4, 3], [self::em()->getRepository(Trade::class)->count(), self::em()->getRepository(City::class)->count()]);
    }

    public function testUnconfirmedTextCannotBePublishedOnHome(): void
    {
        $this->loginAs(User::ROLE_ARTISAN);
        $id = $this->find(HomeContent::class)->id;
        $this->client->request('GET', "/gestion/accueil/$id/modifier");
        $this->client->submitForm('Enregistrer', ['HomeContent[heroText]' => 'Dépannage en 1 h [À CONFIRMER]']);
        self::assertResponseStatusCodeSame(422);
        self::assertStringNotContainsString('CONFIRMER', $this->client->request('GET', '/')->text());
    }

    public function testRestoringKeepsAdministratorFieldsAndExplainsConflicts(): void
    {
        $recorder = self::getContainer()->get(RevisionRecorder::class);
        $trade = $this->find(Trade::class, ['slug' => 'chauffage']);
        [$trade->slug, $trade->title, $trade->room] = ['chauffagiste', 'Titre récent', null];
        self::em()->flush();
        $recorder->record($trade);
        $id = $trade->id;

        $this->loginAs(User::ROLE_ARTISAN);
        $this->client->submit($this->client->request('GET', "/gestion/versions/Trade/$id")->selectButton('Revenir à cette version')->form());
        $trade = $this->find(Trade::class, ['id' => $id]);
        self::assertSame('chauffagiste', $trade->slug);
        self::assertNotSame('Titre récent', $trade->title);

        $this->find(Trade::class, ['slug' => 'chauffe-eau'])->room = Room::Heating;
        self::em()->flush();
        $this->loginAs(User::ROLE_ADMIN);
        $this->client->submit($this->client->request('GET', "/gestion/versions/Trade/$id")->filter('form')->last()->form());
        self::assertResponseRedirects();
        self::assertNull($this->find(Trade::class, ['id' => $id])->room);
    }

    public function testUsedTradeIsNotDeleted(): void
    {
        self::getContainer()->get(DemoLoader::class)->load();
        $this->loginAs(User::ROLE_ADMIN);
        $id = $this->find(Trade::class, ['slug' => 'chauffage'])->id;
        $this->client->request('POST', "/gestion/metiers/$id/supprimer");
        self::assertStringContainsString('est utilisé par ces chantiers', $this->client->followRedirect()->text());
        $this->find(Trade::class, ['slug' => 'chauffage']);
    }
}
