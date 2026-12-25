<?php

namespace App\Tests\Support;

use App\Entity\User;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\KernelBrowser;
use Symfony\Bundle\FrameworkBundle\Test\WebTestCase;
use Symfony\Component\PasswordHasher\Hasher\UserPasswordHasherInterface;

abstract class AdminTestCase extends WebTestCase
{
    protected const PASSWORD = 'pinceau-lavabo-girafe';

    protected KernelBrowser $client;

    protected function setUp(): void
    {
        $this->client = static::createClient();
        static::getContainer()->get('cache.rate_limiter')->clear();
    }

    protected static function em(): EntityManagerInterface
    {
        return static::getContainer()->get(EntityManagerInterface::class);
    }

    protected static function createUser(string $role = User::ROLE_ARTISAN, ?string $totp = null, string $email = 'compte@example.test'): User
    {
        $user = (new User())->setEmail($email)->setRole($role)->setTotpSecret($totp);
        $user->setPassword(static::getContainer()->get(UserPasswordHasherInterface::class)->hashPassword($user, self::PASSWORD));
        static::em()->persist($user);
        static::em()->flush();

        return $user;
    }

    /** Connexion directe, double authentification déjà passée. */
    protected function loginAs(string $role): User
    {
        $user = static::createUser($role, User::ROLE_ADMIN === $role ? 'JBSWY3DPEHPK3PXP' : null, strtolower($role).'@example.test');
        $this->client->loginUser($user);

        return $user;
    }

    protected function submitLogin(string $email, string $password = self::PASSWORD): void
    {
        $this->client->request('GET', '/gestion/connexion');
        $this->client->submitForm('Me connecter', ['_username' => $email, '_password' => $password]);
    }
}
