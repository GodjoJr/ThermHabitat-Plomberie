<?php

namespace App\Security;

use Scheb\TwoFactorBundle\Security\TwoFactor\AuthenticationContextInterface;
use Scheb\TwoFactorBundle\Security\TwoFactor\Condition\TwoFactorConditionInterface;
use Symfony\Component\DependencyInjection\Attribute\Autowire;

/** La deuxième étape de connexion peut être coupée pour une présentation locale, jamais sur le site en ligne. */
final readonly class TwoFactorSwitch implements TwoFactorConditionInterface
{
    public bool $enabled;

    public function __construct(#[Autowire(env: 'bool:TWO_FACTOR')] bool $requested, #[Autowire('%kernel.environment%')] string $environment)
    {
        $this->enabled = $requested || 'prod' === $environment;
    }

    public function shouldPerformTwoFactorAuthentication(AuthenticationContextInterface $context): bool
    {
        return $this->enabled;
    }
}
