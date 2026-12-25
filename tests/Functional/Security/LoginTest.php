<?php

namespace App\Tests\Functional\Security;

use App\Entity\User;
use App\Tests\Support\AdminTestCase;

final class LoginTest extends AdminTestCase
{
    public function testAnonymousIsRedirectedToLogin(): void
    {
        $this->client->request('GET', '/gestion');
        self::assertResponseRedirects();
        self::assertStringEndsWith('/gestion/connexion', (string) $this->client->getResponse()->headers->get('Location'));
    }

    public function testWrongPasswordShowsGenericError(): void
    {
        self::createUser();
        $messages = [];
        foreach (['compte@example.test', 'inconnu@example.test'] as $email) {
            $this->submitLogin($email, 'mauvais-mot-de-passe');
            $messages[] = $this->client->followRedirect()->filter('.error')->text();
        }
        self::assertSame('Adresse e-mail ou mot de passe incorrect.', $messages[0]);
        self::assertSame($messages[0], $messages[1]);
    }

    public function testSixthAttemptIsThrottled(): void
    {
        self::createUser();
        for ($i = 0; $i < 5; ++$i) {
            $this->submitLogin('compte@example.test', 'mauvais-mot-de-passe');
        }
        $this->submitLogin('compte@example.test');
        self::assertStringContainsString('Trop d’essais', $this->client->followRedirect()->filter('.error')->text());
    }

    public function testAdminInheritsArtisan(): void
    {
        $this->loginAs(User::ROLE_ADMIN);
        $this->client->request('GET', '/gestion');
        self::assertResponseIsSuccessful();
        self::assertTrue(self::getContainer()->get('security.authorization_checker')->isGranted(User::ROLE_ARTISAN));
    }

    public function testSessionCookieFlags(): void
    {
        $options = self::getContainer()->getParameter('session.storage.options');
        self::assertTrue($options['cookie_httponly']);
        self::assertSame('lax', $options['cookie_samesite']);
        self::assertSame('auto', $options['cookie_secure']);
    }
}
