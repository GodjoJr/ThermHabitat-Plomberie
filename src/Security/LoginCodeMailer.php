<?php

namespace App\Security;

use App\Mail\SiteMailer;
use Scheb\TwoFactorBundle\Mailer\AuthCodeMailerInterface;
use Scheb\TwoFactorBundle\Model\Email\TwoFactorInterface;

final readonly class LoginCodeMailer implements AuthCodeMailerInterface
{
    public function __construct(private SiteMailer $mailer)
    {
    }

    public function sendAuthCode(TwoFactorInterface $user): void
    {
        $this->mailer->send($user->getEmailAuthRecipient(), 'Votre code de connexion', 'code_connexion', ['code' => $user->getEmailAuthCode()]);
    }
}
