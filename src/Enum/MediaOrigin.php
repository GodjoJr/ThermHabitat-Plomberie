<?php

namespace App\Enum;

use Symfony\Contracts\Translation\TranslatableInterface;
use Symfony\Contracts\Translation\TranslatorInterface;

enum MediaOrigin: string implements TranslatableInterface
{
    case Own = 'own';
    case FreeLicense = 'free_license';

    public function label(): string
    {
        return match ($this) {
            self::Own => 'Photo de l’entreprise',
            self::FreeLicense => 'Image libre de droits',
        };
    }

    public function trans(TranslatorInterface $translator, ?string $locale = null): string
    {
        return $this->label();
    }
}
