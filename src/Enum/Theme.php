<?php

namespace App\Enum;

use Symfony\Contracts\Translation\TranslatableInterface;
use Symfony\Contracts\Translation\TranslatorInterface;

enum Theme: string implements TranslatableInterface
{
    case Eau = 'eau';
    case Cuivre = 'cuivre';
    case Laiton = 'laiton';
    case Sapin = 'sapin';

    public function label(): string
    {
        return match ($this) {
            self::Eau => 'Marine et eau',
            self::Cuivre => 'Marine et cuivre',
            self::Laiton => 'Marine et laiton',
            self::Sapin => 'Vert sapin',
        };
    }

    /** Couleur de fond, reprise par la barre du navigateur sur téléphone. */
    public function background(): string
    {
        return match ($this) {
            self::Eau => '#f3f6fa',
            self::Cuivre => '#f4f6f9',
            self::Laiton => '#f5f6f8',
            self::Sapin => '#f1f7f4',
        };
    }

    public function trans(TranslatorInterface $translator, ?string $locale = null): string
    {
        return $this->label();
    }
}
