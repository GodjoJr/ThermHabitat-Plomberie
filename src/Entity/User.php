<?php

namespace App\Entity;

use App\Repository\UserRepository;
use Doctrine\DBAL\Types\Types;
use Doctrine\ORM\Mapping as ORM;
use Scheb\TwoFactorBundle\Model\BackupCodeInterface;
use Scheb\TwoFactorBundle\Model\Email\TwoFactorInterface as EmailTwoFactorInterface;
use Scheb\TwoFactorBundle\Model\Totp\TotpConfiguration;
use Scheb\TwoFactorBundle\Model\Totp\TotpConfigurationInterface;
use Scheb\TwoFactorBundle\Model\Totp\TwoFactorInterface as TotpTwoFactorInterface;
use Scheb\TwoFactorBundle\Model\TrustedDeviceInterface;
use Symfony\Bridge\Doctrine\Validator\Constraints\UniqueEntity;
use Symfony\Component\Security\Core\User\PasswordAuthenticatedUserInterface;
use Symfony\Component\Security\Core\User\UserInterface;
use Symfony\Component\Validator\Constraints as Assert;

#[ORM\Entity(repositoryClass: UserRepository::class)]
#[UniqueEntity('email', message: 'Un compte utilise déjà cette adresse.')]
class User implements UserInterface, PasswordAuthenticatedUserInterface, EmailTwoFactorInterface, TotpTwoFactorInterface, BackupCodeInterface, TrustedDeviceInterface, \Stringable
{
    public const ROLE_ARTISAN = 'ROLE_ARTISAN';
    public const ROLE_ADMIN = 'ROLE_ADMIN';

    #[ORM\Id, ORM\GeneratedValue, ORM\Column]
    private ?int $id = null;

    #[ORM\Column(length: 180, unique: true)]
    #[Assert\NotBlank(message: 'Indiquez une adresse e-mail.'), Assert\Email(message: 'Cette adresse e-mail n’est pas valide.')]
    private string $email = '';

    #[ORM\Column(length: 30)]
    #[Assert\Choice([self::ROLE_ARTISAN, self::ROLE_ADMIN])]
    private string $role = self::ROLE_ARTISAN;

    #[ORM\Column]
    private string $password = '';

    #[ORM\Column(length: 10, nullable: true)]
    private ?string $emailAuthCode = null;

    #[ORM\Column(type: Types::DATETIME_IMMUTABLE, nullable: true)]
    private ?\DateTimeImmutable $emailAuthCodeExpiresAt = null;

    #[ORM\Column(nullable: true)]
    private ?string $totpSecret = null;

    /** @var list<string> Empreintes des codes de secours */
    #[ORM\Column(type: Types::JSON)]
    private array $backupCodes = [];

    #[ORM\Column]
    private int $trustedVersion = 1;

    public function __toString(): string
    {
        return $this->email;
    }

    public function getId(): ?int
    {
        return $this->id;
    }

    public function getEmail(): string
    {
        return $this->email;
    }

    public function setEmail(string $email): self
    {
        $this->email = mb_strtolower(trim($email));

        return $this;
    }

    public function getRole(): string
    {
        return $this->role;
    }

    public function setRole(string $role): self
    {
        $this->role = $role;

        return $this;
    }

    public function getRoles(): array
    {
        return [$this->role];
    }

    public function isAdmin(): bool
    {
        return self::ROLE_ADMIN === $this->role;
    }

    public function getUserIdentifier(): string
    {
        return '' !== $this->email ? $this->email : throw new \LogicException('Compte sans adresse e-mail.');
    }

    public function getPassword(): string
    {
        return $this->password;
    }

    public function setPassword(string $hash): self
    {
        $this->password = $hash;

        return $this;
    }

    #[\Deprecated]
    public function eraseCredentials(): void
    {
    }

    // Code par e-mail : l'artisan

    public function isEmailAuthEnabled(): bool
    {
        return !$this->isAdmin();
    }

    public function getEmailAuthRecipient(): string
    {
        return $this->email;
    }

    public function getEmailAuthCode(): ?string
    {
        if (null === $this->emailAuthCodeExpiresAt || $this->emailAuthCodeExpiresAt < \Symfony\Component\Clock\now()) {
            return null;
        }

        return $this->emailAuthCode;
    }

    public function setEmailAuthCode(string $authCode): void
    {
        $this->emailAuthCode = $authCode;
        $this->emailAuthCodeExpiresAt = \Symfony\Component\Clock\now('+10 minutes');
    }

    public function clearEmailAuthCode(): void
    {
        $this->emailAuthCode = null;
        $this->emailAuthCodeExpiresAt = null;
    }

    // Application d'authentification : l'administrateur

    public function isTotpAuthenticationEnabled(): bool
    {
        return $this->isAdmin() && null !== $this->totpSecret;
    }

    public function getTotpAuthenticationUsername(): string
    {
        return $this->email;
    }

    public function getTotpAuthenticationConfiguration(): ?TotpConfigurationInterface
    {
        return null === $this->totpSecret ? null : new TotpConfiguration($this->totpSecret, TotpConfiguration::ALGORITHM_SHA1, 30, 6);
    }

    public function setTotpSecret(?string $secret): self
    {
        $this->totpSecret = $secret;

        return $this;
    }

    public function hasTwoFactor(): bool
    {
        return $this->isEmailAuthEnabled() || $this->isTotpAuthenticationEnabled();
    }

    public function isBackupCode(string $code): bool
    {
        return \in_array(self::hashBackupCode($code), $this->backupCodes, true);
    }

    public function invalidateBackupCode(string $code): void
    {
        $this->backupCodes = array_values(array_diff($this->backupCodes, [self::hashBackupCode($code)]));
    }

    /** @param list<string> $codes */
    public function setBackupCodes(array $codes): self
    {
        $this->backupCodes = array_map(self::hashBackupCode(...), $codes);

        return $this;
    }

    private static function hashBackupCode(string $code): string
    {
        return hash('sha256', strtolower((string) preg_replace('/[^a-z0-9]/i', '', $code)));
    }

    public function getTrustedTokenVersion(): int
    {
        return $this->trustedVersion;
    }

    /** Oublie la double authentification et tous les appareils de confiance. */
    public function resetTwoFactor(): self
    {
        $this->totpSecret = null;
        $this->backupCodes = [];
        $this->clearEmailAuthCode();
        ++$this->trustedVersion;

        return $this;
    }
}
