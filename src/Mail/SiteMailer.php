<?php

namespace App\Mail;

use Symfony\Bridge\Twig\Mime\TemplatedEmail;
use Symfony\Component\DependencyInjection\Attribute\Autowire;
use Symfony\Component\Mailer\Exception\TransportExceptionInterface;
use Symfony\Component\Mailer\MailerInterface;
use Symfony\Component\Mime\Address;

final readonly class SiteMailer
{
    public function __construct(
        private MailerInterface $mailer,
        #[Autowire(env: 'MAILER_FROM')] private string $from,
    ) {
    }

    /**
     * Envoie templates/email/{template}.html.twig et .txt.twig.
     *
     * @param array<string, mixed> $context
     *
     * @throws TransportExceptionInterface
     */
    public function send(string $to, string $subject, string $template, array $context = [], ?string $replyTo = null): void
    {
        $email = (new TemplatedEmail())
            ->from(Address::create($this->from))
            ->to($to)
            ->subject($subject)
            ->htmlTemplate("email/$template.html.twig")
            ->textTemplate("email/$template.txt.twig")
            ->context($context + ['subject' => $subject]);
        if (null !== $replyTo) {
            $email->replyTo($replyTo);
        }
        $this->mailer->send($email);
    }
}
