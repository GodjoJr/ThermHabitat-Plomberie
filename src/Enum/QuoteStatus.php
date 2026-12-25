<?php

namespace App\Enum;

use Symfony\Contracts\Translation\TranslatableInterface;
use Symfony\Contracts\Translation\TranslatorInterface;

enum QuoteStatus: string implements TranslatableInterface
{
    case New = 'new';
    case CalledBack = 'called_back';
    case QuoteSent = 'quote_sent';
    case Closed = 'closed';

    public function label(): string
    {
        return match ($this) {
            self::New => 'Nouvelle',
            self::CalledBack => 'Client rappelé',
            self::QuoteSent => 'Devis envoyé',
            self::Closed => 'Terminée',
        };
    }

    public function trans(TranslatorInterface $translator, ?string $locale = null): string
    {
        return $this->label();
    }
}
