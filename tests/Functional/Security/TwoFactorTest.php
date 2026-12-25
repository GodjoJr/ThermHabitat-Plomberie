<?php

namespace App\Tests\Functional\Security;

use App\Entity\User;
use App\Tests\Support\AdminTestCase;
use OTPHP\TOTP;
use PHPUnit\Framework\Attributes\After;
use Symfony\Bundle\FrameworkBundle\Console\Application;
use Symfony\Component\Clock\Clock;
use Symfony\Component\Clock\MockClock;
use Symfony\Component\Clock\NativeClock;
use Symfony\Component\Console\Tester\CommandTester;

final class TwoFactorTest extends AdminTestCase
{
    private const SECRET = 'JBSWY3DPEHPK3PXP';

    #[After]
    public function restoreClock(): void
    {
        Clock::set(new NativeClock());
    }

    private function emailedCode(): string
    {
        // Le code part quand la page de saisie s'affiche.
        $this->client->request('GET', '/gestion/code');
        self::assertEmailCount(1);
        preg_match('/\b(\d{6})\b/', (string) self::getMailerMessage()?->getTextBody(), $m);

        return $m[1] ?? self::fail('Aucun code à 6 chiffres dans l’e-mail.');
    }

    private function submitCode(string $code, bool $trust = false): void
    {
        $this->client->request('GET', '/gestion/code');
        $form = $this->client->getCrawler()->selectButton('Continuer')->form(['_auth_code' => $code]);
        if ($trust) {
            $form['_trusted']->tick();
        }
        $this->client->submit($form);
    }

    private function assertLoggedIn(bool $expected): void
    {
        $this->client->request('GET', '/gestion');
        $expected ? self::assertResponseIsSuccessful() : self::assertResponseRedirects();
    }

    public function testArtisanReceivesSixDigitCodeByEmail(): void
    {
        self::createUser();
        $this->submitLogin('compte@example.test');
        $code = $this->emailedCode();
        $this->submitCode($code);
        $this->assertLoggedIn(true);
    }

    public function testEmailCodeExpiresAfterTenMinutes(): void
    {
        self::createUser();
        $this->submitLogin('compte@example.test');
        $code = $this->emailedCode();
        Clock::set(new MockClock('+11 minutes'));
        $this->submitCode($code);
        $this->assertLoggedIn(false);
    }

    public function testNoAdminPageWithPasswordOnly(): void
    {
        self::createUser();
        $this->submitLogin('compte@example.test');
        $this->client->request('GET', '/gestion');
        self::assertResponseRedirects();
        self::assertStringEndsWith('/gestion/code', (string) $this->client->getResponse()->headers->get('Location'));
    }

    public function testCodeGuessingIsLimited(): void
    {
        self::createUser(User::ROLE_ADMIN, self::SECRET);
        $this->submitLogin('compte@example.test');
        for ($i = 0; $i < 5; ++$i) {
            $this->submitCode('000000');
        }
        $this->submitCode(TOTP::createFromSecret(self::SECRET)->now());
        self::assertResponseStatusCodeSame(429);
    }

    public function testAdminMustSetUpTotpAtFirstLogin(): void
    {
        self::createUser(User::ROLE_ADMIN);
        $this->submitLogin('compte@example.test');
        $this->client->request('GET', '/gestion');
        self::assertResponseRedirects('/gestion/double-authentification');
        $crawler = $this->client->followRedirect();
        $secret = str_replace(' ', '', $crawler->filter('li code')->text());
        $this->client->submitForm('Activer la protection', ['code' => '000000']);
        self::assertResponseStatusCodeSame(422);
        $this->client->submitForm('Activer la protection', ['code' => TOTP::createFromSecret($secret)->now()]);
        self::assertSelectorCount(10, '.codes li');
        $this->assertLoggedIn(true);
    }

    public function testBackupCodeWorksOnlyOnce(): void
    {
        $user = self::createUser(User::ROLE_ADMIN, self::SECRET);
        $user->setBackupCodes(['aaaa-bbbb-cccc']);
        self::em()->flush();

        foreach ([true, false] as $expected) {
            $this->client->getCookieJar()->clear();
            $this->submitLogin('compte@example.test');
            $this->submitCode('aaaa-bbbb-cccc');
            $this->assertLoggedIn($expected);
        }
    }

    public function testTrustedDeviceSkipsCodeFor30Days(): void
    {
        self::createUser(User::ROLE_ADMIN, self::SECRET);
        $this->submitLogin('compte@example.test');
        $this->submitCode(TOTP::createFromSecret(self::SECRET)->now(), true);
        $cookie = $this->client->getCookieJar()->get('appareil_de_confiance');
        self::assertNotNull($cookie, implode(', ', array_map(static fn ($c) => (string) $c, $this->client->getCookieJar()->all())).' | '.$this->client->getResponse()->headers);
        self::assertEqualsWithDelta(time() + 30 * 86400, (int) $cookie->getExpiresTime(), 60);

        $this->client->getCookieJar()->expire('MOCKSESSID');
        $this->client->getCookieJar()->expire('thp');
        $this->submitLogin('compte@example.test');
        $this->assertLoggedIn(true);
    }

    public function testResetRequestDoesNotRevealAccounts(): void
    {
        self::createUser();
        $pages = [];
        foreach (['compte@example.test', 'inconnu@example.test'] as $email) {
            $this->client->request('GET', '/gestion/mot-de-passe-oublie');
            $this->client->submitForm('Recevoir le lien', ['email' => $email]);
            $pages[] = $this->client->getCrawler()->filter('main')->text();
        }
        self::assertSame($pages[0], $pages[1]);
    }

    public function testPasswordCanBeResetOnce(): void
    {
        self::createUser();
        $this->client->request('GET', '/gestion/mot-de-passe-oublie');
        $this->client->submitForm('Recevoir le lien', ['email' => 'compte@example.test']);
        preg_match('#/gestion/mot-de-passe/\S+#', (string) self::getMailerMessage()?->getTextBody(), $m);
        $link = $m[0];
        $this->client->request('GET', $link);
        $this->client->followRedirect();
        $this->client->submitForm('Enregistrer', ['password' => 'court', 'confirmation' => 'court']);
        self::assertResponseStatusCodeSame(422);
        $this->client->submitForm('Enregistrer', ['password' => 'nouveau-robinet-dore', 'confirmation' => 'nouveau-robinet-dore']);
        self::assertResponseRedirects('/gestion/connexion');
        $this->client->request('GET', $link);
        $this->client->followRedirect();
        self::assertResponseStatusCodeSame(410);
    }

    public function testAdminCanResetArtisanTwoFactor(): void
    {
        $user = self::createUser(User::ROLE_ADMIN, self::SECRET);
        $version = $user->getTrustedTokenVersion();
        $tester = new CommandTester((new Application(self::$kernel))->find('app:utilisateur:reinitialiser-2fa'));
        $tester->execute(['email' => 'compte@example.test']);
        $tester->assertCommandIsSuccessful();
        self::em()->refresh($user);
        self::assertFalse($user->isTotpAuthenticationEnabled());
        self::assertGreaterThan($version, $user->getTrustedTokenVersion());
    }
}
