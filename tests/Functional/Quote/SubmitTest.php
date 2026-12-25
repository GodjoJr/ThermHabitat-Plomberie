<?php

namespace App\Tests\Functional\Quote;

use App\Command\PurgeQuoteRequestsCommand;
use App\Entity\Intervention;
use App\Entity\QuoteRequest;
use App\Entity\SiteSettings;
use App\Entity\User;
use App\Enum\EmailState;
use App\Enum\QuoteStatus;
use App\Quote\QuoteNotifier;
use App\Tests\Support\AdminTestCase;
use App\Tests\Support\Images;
use PHPUnit\Framework\Attributes\After;
use Symfony\Component\Clock\Clock;
use Symfony\Component\Clock\MockClock;
use Symfony\Component\Clock\NativeClock;
use Symfony\Component\Console\Tester\CommandTester;
use Symfony\Component\HttpFoundation\File\UploadedFile;

final class SubmitTest extends AdminTestCase
{
    private const JSON = ['HTTP_ACCEPT' => 'application/json'];

    protected function setUp(): void
    {
        parent::setUp();
        self::em()->getRepository(SiteSettings::class)->findOneBy([])->notificationEmail = 'artisan@example.test';
        self::em()->flush();
    }

    #[After]
    public function restoreClock(): void
    {
        Clock::set(new NativeClock());
    }

    /**
     * Affiche le formulaire, attend, puis renvoie ses valeurs.
     *
     * @param array<string, mixed> $values
     *
     * @return array<string, mixed>
     */
    private function form(array $values = [], string $wait = '+1 minute'): array
    {
        $crawler = $this->client->request('GET', '/estimation');
        self::assertResponseIsSuccessful();
        $form = $crawler->filter('[data-quote-form]')->form()->getPhpValues();
        Clock::set(new MockClock($wait));

        return ['devis' => $values + ['name' => 'Camille Essai', 'phone' => '06 12 34 56 78', 'town' => 'Beaumont', 'message' => 'Mon évier fuit.'] + $form['devis']];
    }

    /**
     * @param array<string, mixed>  $data
     * @param array<string, mixed>  $files
     * @param array<string, string> $server
     *
     * @return array<string, mixed>
     */
    private function send(array $data, array $files = [], array $server = []): array
    {
        $this->client->request('POST', '/devis', $data, $files, $server + self::JSON);

        return json_decode((string) $this->client->getResponse()->getContent(), true) ?? [];
    }

    /** @return list<QuoteRequest> */
    private function requests(): array
    {
        self::em()->clear();

        return self::em()->getRepository(QuoteRequest::class)->findAll();
    }

    private function price(int $min, int $max): Intervention
    {
        $item = self::em()->getRepository(Intervention::class)->findOneBy(['name' => 'Réparer une fuite']) ?? self::fail();
        [$item->priceMin, $item->priceMax] = [$min, $max];
        self::em()->flush();

        return $item;
    }

    public function testRequestIsSavedAndEmailed(): void
    {
        $item = $this->price(90, 250);
        $answer = $this->send($this->form(['intervention' => (string) $item->id, 'phone' => '+33 6 12 34 56 78', 'email' => 'camille@example.test']));
        self::assertResponseStatusCodeSame(201);
        self::assertStringContainsString('bien envoyée', $answer['message']);
        self::assertEmailCount(2);
        $email = self::getMailerMessage();
        self::assertEmailAddressContains($email, 'Reply-To', 'camille@example.test');
        self::assertEmailTextBodyContains($email, '06 12 34 56 78');

        $request = $this->requests()[0];
        self::assertSame('+33612345678', $request->phone);
        self::assertSame(EmailState::Sent, $request->emailState);
        self::assertSame("Entre 90\u{00A0}€ et 250\u{00A0}€", $request->seenPrice);

        $this->price(500, 900);
        self::assertSame("Entre 90\u{00A0}€ et 250\u{00A0}€", $this->requests()[0]->seenPrice, 'La demande garde le prix vu par le client.');
    }

    public function testNoReceiptWithoutClientEmail(): void
    {
        $this->send($this->form());
        self::assertEmailCount(1);
        self::assertFalse(self::getMailerMessage()?->getHeaders()->has('Reply-To'));
    }

    public function testRequestIsKeptWhenEmailFails(): void
    {
        self::em()->getRepository(SiteSettings::class)->findOneBy([])->notificationEmail = null;
        self::em()->flush();
        $this->send($this->form());
        self::assertResponseStatusCodeSame(201);
        self::assertSame(EmailState::Failed, $this->requests()[0]->emailState);
    }

    public function testLineBreaksInNameCannotInjectHeaders(): void
    {
        $request = new QuoteRequest();
        [$request->submissionKey, $request->name, $request->phone, $request->town, $request->message] = ['k', "Moi\r\nBcc: pirate@example.test", '+33612345678', 'Riom', 'Test'];
        self::em()->persist($request);
        self::em()->flush();
        self::getContainer()->get(QuoteNotifier::class)->notify($request);
        self::assertSame('Demande de devis : Moi Bcc: pirate@example.test, Riom', self::getMailerMessage()?->getSubject());
        self::assertFalse(self::getMailerMessage()->getHeaders()->has('Bcc'));
    }

    public function testUnusableEmailIsExplained(): void
    {
        foreach (['jean.@example.test', 'jean..dupont@example.test'] as $email) {
            $answer = $this->send($this->form(['email' => $email]));
            self::assertResponseStatusCodeSame(422);
            self::assertArrayHasKey('email', $answer['errors']);
        }
    }

    public function testCorrectedRequestIsNotLost(): void
    {
        $data = $this->form(['email' => 'faute@example.test']);
        $this->send($data);
        $data['devis']['email'] = 'juste@example.test';
        $this->send($data);
        self::assertSame(['faute@example.test', 'juste@example.test'], array_map(static fn (QuoteRequest $r) => $r->email, $this->requests()));
        $data['devis']['submissionKey'] = '';
        $this->send($data);
        self::assertResponseStatusCodeSame(422);
    }

    public function testErrorsAreExplainedByField(): void
    {
        $answer = $this->send($this->form(['name' => '', 'phone' => '12345', 'email' => 'pas-une-adresse']));
        self::assertResponseStatusCodeSame(422);
        self::assertSame(['name', 'phone', 'email'], array_keys($answer['errors']));
        self::assertStringContainsString('dix chiffres', $answer['errors']['phone']);
        self::assertSame([], $this->requests());
    }

    public function testSameSubmissionTwiceCreatesOneRequest(): void
    {
        $data = $this->form();
        $this->send($data);
        $this->send($data);
        self::assertResponseStatusCodeSame(201);
        self::assertCount(1, $this->requests());

        $data['devis']['message'] = 'Autre besoin, depuis la même page.';
        $this->send($data);
        self::assertCount(2, $this->requests());
    }

    public function testFormOpenedSixHoursAgoIsAccepted(): void
    {
        $this->send($this->form(wait: '+6 hours'));
        self::assertResponseStatusCodeSame(201);
        self::assertCount(1, $this->requests());
    }

    public function testRobotsAreSilentlyDropped(): void
    {
        $this->send($this->form(['site_web' => 'https://spam.example']));
        self::assertResponseStatusCodeSame(201);
        $this->send($this->form(wait: '+1 second'));
        self::assertResponseStatusCodeSame(201);
        $data = $this->form();
        $data['devis']['stamp'] = '1.faux';
        $this->send($data);
        self::assertSame([], $this->requests());
    }

    public function testOversizedPostGetsClearMessage(): void
    {
        $answer = $this->send([], server: ['CONTENT_LENGTH' => (string) (5 * 1024 ** 3)]);
        self::assertResponseStatusCodeSame(413);
        self::assertStringContainsString('trop lourdes', $answer['message']);
    }

    public function testSixthRequestInOneHourIsLimited(): void
    {
        for ($i = 1; $i <= 6; ++$i) {
            $this->send($this->form(['message' => "Demande $i"]));
        }
        self::assertResponseStatusCodeSame(429);
        self::assertCount(5, $this->requests());
    }

    public function testForeignSiteCannotSubmit(): void
    {
        $answer = $this->send($this->form(), server: ['HTTP_ORIGIN' => 'https://pirate.example', 'HTTP_REFERER' => 'https://pirate.example/']);
        self::assertResponseStatusCodeSame(422);
        self::assertArrayHasKey('form', $answer['errors']);
        self::assertSame([], $this->requests());
    }

    public function testWorksWithoutJavaScript(): void
    {
        $this->client->request('POST', '/devis', $this->form(['name' => '']));
        self::assertResponseStatusCodeSame(422);
        self::assertInputValueSame('devis[town]', 'Beaumont');
        self::assertSelectorTextContains('[data-field=name] .field-error', 'Indiquez votre nom.');
        $this->client->request('POST', '/devis', $this->form());
        self::assertResponseRedirects('/devis');
        self::assertStringContainsString('bien envoyée', $this->client->followRedirect()->text());
    }

    public function testPhotosArePrivate(): void
    {
        $photo = static fn () => new UploadedFile(Images::jpeg(2000, 1200), 'IMG 1.jpg', test: true);
        $answer = $this->send($this->form(), ['devis' => ['photos' => [$photo(), $photo(), $photo(), $photo()]]]);
        self::assertStringContainsString('3 photos', $answer['errors']['photos']);

        $this->send($this->form(), ['devis' => ['photos' => [$photo()]]]);
        self::assertResponseStatusCodeSame(201);
        $stored = $this->requests()[0]->photos->first() ?: self::fail();
        $file = self::getContainer()->getParameter('app.storage_dir')."/devis/$stored->token/1600.jpg";
        self::assertFileExists($file);
        self::assertStringNotContainsString('/public/', $file);

        $url = "/gestion/demandes/photo/$stored->token";
        $this->client->request('GET', $url);
        self::assertResponseRedirects();
        Clock::set(new NativeClock());
        $this->loginAs(User::ROLE_ARTISAN);
        $this->client->request('GET', $url);
        self::assertResponseIsSuccessful();
        self::assertStringContainsString('private', (string) $this->client->getResponse()->headers->get('Cache-Control'));

        Clock::set(new MockClock('+3 years +1 day'));
        $tester = new CommandTester(self::getContainer()->get(PurgeQuoteRequestsCommand::class));
        $tester->execute(['--simulation' => true]);
        self::assertCount(1, $this->requests());
        $tester->execute([]);
        self::assertSame([], $this->requests());
        self::assertFileDoesNotExist($file);
    }

    public function testPurgeKeepsRecentContacts(): void
    {
        $this->send($this->form());
        Clock::set(new MockClock('+3 years -1 day'));
        (new CommandTester(self::getContainer()->get(PurgeQuoteRequestsCommand::class)))->execute([]);
        self::assertCount(1, $this->requests());
    }

    public function testArtisanFollowsRequest(): void
    {
        $this->send($this->form());
        $request = $this->requests()[0];
        $request->lastContactAt = new \DateTimeImmutable('-10 days');
        self::em()->flush();
        Clock::set(new NativeClock());
        $this->loginAs(User::ROLE_ARTISAN);
        self::assertStringContainsString('1 nouvelle', $this->client->request('GET', '/gestion')->filter('.big-actions')->text());
        $this->client->request('GET', '/gestion/demandes');
        self::assertResponseIsSuccessful();
        $crawler = $this->client->request('GET', "/gestion/demandes/$request->id");
        self::assertStringContainsString('Mon évier fuit.', $crawler->text());
        $this->client->submitForm('Enregistrer le suivi', ['status' => 'called_back']);
        $request = $this->requests()[0];
        self::assertSame(QuoteStatus::CalledBack, $request->status);
        self::assertGreaterThan(new \DateTimeImmutable('-1 hour'), $request->lastContactAt);
        $this->client->request('POST', "/gestion/demandes/$request->id/supprimer");
        self::assertResponseStatusCodeSame(403);
        self::assertCount(1, $this->requests());
    }
}
