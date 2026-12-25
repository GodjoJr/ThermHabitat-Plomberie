<?php

namespace App\Security;

use App\Entity\User;
use Doctrine\ORM\EntityManagerInterface;
use Scheb\TwoFactorBundle\Security\TwoFactor\Event\TwoFactorAuthenticationEvent;
use Scheb\TwoFactorBundle\Security\TwoFactor\Event\TwoFactorAuthenticationEvents;
use Symfony\Bundle\SecurityBundle\Security;
use Symfony\Component\DependencyInjection\Attribute\Autowire;
use Symfony\Component\EventDispatcher\Attribute\AsEventListener;
use Symfony\Component\HttpFoundation\RedirectResponse;
use Symfony\Component\HttpKernel\Event\RequestEvent;
use Symfony\Component\HttpKernel\Exception\TooManyRequestsHttpException;
use Symfony\Component\HttpKernel\KernelEvents;
use Symfony\Component\RateLimiter\LimiterInterface;
use Symfony\Component\RateLimiter\RateLimiterFactoryInterface;
use Symfony\Component\Routing\Generator\UrlGeneratorInterface;

/** Limite les essais de code et impose l'application d'authentification aux administrateurs. */
final readonly class TwoFactorGuard
{
    public function __construct(
        private Security $security,
        private UrlGeneratorInterface $urls,
        private EntityManagerInterface $em,
        #[Autowire(service: 'limiter.two_factor')] private RateLimiterFactoryInterface $limiter,
        private TwoFactorSwitch $switch,
    ) {
    }

    #[AsEventListener(event: TwoFactorAuthenticationEvents::ATTEMPT)]
    public function onAttempt(TwoFactorAuthenticationEvent $event): void
    {
        $limit = $this->limiterFor($event)->consume(0);
        if ($limit->getRemainingTokens() < 1) {
            throw new TooManyRequestsHttpException(max(1, $limit->getRetryAfter()->getTimestamp() - time()), 'Trop d’essais. Attendez 15 minutes avant de recommencer.');
        }
    }

    #[AsEventListener(event: TwoFactorAuthenticationEvents::FAILURE)]
    public function onFailure(TwoFactorAuthenticationEvent $event): void
    {
        $this->limiterFor($event)->consume();
    }

    #[AsEventListener(event: TwoFactorAuthenticationEvents::SUCCESS)]
    public function onSuccess(TwoFactorAuthenticationEvent $event): void
    {
        $this->limiterFor($event)->reset();
        $user = $event->getToken()->getUser();
        if ($user instanceof User) {
            $user->clearEmailAuthCode();
            $this->em->flush();
        }
    }

    #[AsEventListener(event: KernelEvents::REQUEST, priority: -10)]
    public function requireSetup(RequestEvent $event): void
    {
        $path = $event->getRequest()->getPathInfo();
        if (!$event->isMainRequest() || !str_starts_with($path, '/gestion') || preg_match('#^/gestion/(double-authentification|deconnexion|connexion|code|mot-de-passe)#', $path)) {
            return;
        }
        $user = $this->security->getUser();
        if ($this->switch->enabled && $user instanceof User && !$user->hasTwoFactor()) {
            $event->setResponse(new RedirectResponse($this->urls->generate('admin_two_factor_setup')));
        }
    }

    private function limiterFor(TwoFactorAuthenticationEvent $event): LimiterInterface
    {
        return $this->limiter->create($event->getToken()->getUserIdentifier());
    }
}
