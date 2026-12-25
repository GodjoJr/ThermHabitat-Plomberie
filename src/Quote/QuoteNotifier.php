<?php

namespace App\Quote;

use App\Content\SiteContent;
use App\Entity\QuoteRequest;
use App\Enum\EmailState;
use App\Mail\SiteMailer;
use Doctrine\ORM\EntityManagerInterface;
use Psr\Log\LoggerInterface;

final readonly class QuoteNotifier
{
    public function __construct(private SiteMailer $mailer, private SiteContent $content, private EntityManagerInterface $em, private LoggerInterface $logger)
    {
    }

    /** Prévient l'artisan et le client. Ne lève jamais d'exception : la demande est déjà enregistrée. */
    public function notify(QuoteRequest $request): bool
    {
        $to = $this->content->settings()->notificationEmail;
        $context = ['request' => $request, 'business' => $this->content->business()];
        try {
            if (null === $to) {
                throw new \RuntimeException('Aucune adresse de réception dans les réglages.');
            }
            // Objet sur une ligne : un nom piégé ne peut pas ajouter d'en-tête.
            $subject = \sprintf('Demande de devis : %s, %s', $this->line($request->name), $this->line($request->town));
            $this->mailer->send($to, $subject, 'demande_artisan', $context, $request->email);
            $request->emailState = EmailState::Sent;
        } catch (\Throwable $e) {
            $this->logger->error('E-mail de demande non envoyé (demande {id}) : {reason}', ['id' => $request->id, 'reason' => $e->getMessage()]);
            $request->emailState = EmailState::Failed;
        }
        $this->em->flush();

        if (null !== $request->email) {
            try {
                $this->mailer->send($request->email, 'Votre demande est bien reçue', 'accuse_client', $context);
            } catch (\Throwable $e) {
                $this->logger->warning('Accusé de réception non envoyé (demande {id}) : {reason}', ['id' => $request->id, 'reason' => $e->getMessage()]);
            }
        }

        return EmailState::Sent === $request->emailState;
    }

    private function line(?string $text): string
    {
        return trim((string) preg_replace('/\s+/', ' ', (string) $text));
    }
}
