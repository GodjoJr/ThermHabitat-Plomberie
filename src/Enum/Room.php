<?php

namespace App\Enum;

use Symfony\Contracts\Translation\TranslatableInterface;
use Symfony\Contracts\Translation\TranslatorInterface;

enum Room: string implements TranslatableInterface
{
    case Bathroom = 'bathroom';
    case Kitchen = 'kitchen';
    case Heating = 'heating';
    case WaterHeater = 'water_heater';

    public function label(): string
    {
        return match ($this) {
            self::Bathroom => 'Salle de bain',
            self::Kitchen => 'Cuisine',
            self::Heating => 'Radiateur',
            self::WaterHeater => 'Chauffe-eau',
        };
    }

    public function trans(TranslatorInterface $translator, ?string $locale = null): string
    {
        return $this->label();
    }
}
