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

    public function trans(TranslatorInterface $translator, ?string $locale = null): string
    {
        return $this->label();
    }
}
