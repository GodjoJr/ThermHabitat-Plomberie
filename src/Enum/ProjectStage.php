<?php

namespace App\Enum;

use Symfony\Contracts\Translation\TranslatableInterface;
use Symfony\Contracts\Translation\TranslatorInterface;

enum ProjectStage: string implements TranslatableInterface
{
    case Before = 'before';
    case During = 'during';
    case After = 'after';

    public function label(): string
    {
        return match ($this) {
            self::Before => 'Avant',
            self::During => 'Pendant',
            self::After => 'Après',
        };
    }

    public function trans(TranslatorInterface $translator, ?string $locale = null): string
    {
        return $this->label();
    }
}
