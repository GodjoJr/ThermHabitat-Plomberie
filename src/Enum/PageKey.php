<?php

namespace App\Enum;

use Symfony\Contracts\Translation\TranslatableInterface;
use Symfony\Contracts\Translation\TranslatorInterface;

enum PageKey: string implements TranslatableInterface
{
    case Estimate = 'estimate';
    case Projects = 'projects';
    case Area = 'area';
    case Contact = 'contact';
    case Legal = 'legal';
    case Privacy = 'privacy';

    public function label(): string
    {
        return match ($this) {
            self::Estimate => 'Estimation',
            self::Projects => 'Réalisations',
            self::Area => 'Zone d’intervention',
            self::Contact => 'Contact',
            self::Legal => 'Mentions légales',
            self::Privacy => 'Confidentialité',
        };
    }

    public function trans(TranslatorInterface $translator, ?string $locale = null): string
    {
        return $this->label();
    }

    /** Pages réservées à l'administrateur. */
    public function isLegal(): bool
    {
        return self::Legal === $this || self::Privacy === $this;
    }
}
