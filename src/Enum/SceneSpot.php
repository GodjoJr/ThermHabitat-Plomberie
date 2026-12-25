<?php

namespace App\Enum;

use Symfony\Contracts\Translation\TranslatableInterface;
use Symfony\Contracts\Translation\TranslatorInterface;

/** Élément cliquable du dessin en haut d'une page métier. Chaque pièce a les siens. */
enum SceneSpot: string implements TranslatableInterface
{
    case Shower = 'shower';
    case Toilet = 'toilet';
    case Basin = 'basin';
    case Tap = 'tap';
    case Drain = 'drain';
    case Leak = 'leak';
    case Valve = 'valve';
    case ColdRadiator = 'cold_radiator';
    case Radiator = 'radiator';
    case BoilerCare = 'boiler_care';
    case Boiler = 'boiler';
    case Safety = 'safety';
    case Tank = 'tank';

    public function room(): Room
    {
        return match ($this) {
            self::Shower, self::Toilet, self::Basin => Room::Bathroom,
            self::Tap, self::Drain, self::Leak, self::Valve => Room::Kitchen,
            self::ColdRadiator, self::Radiator, self::BoilerCare, self::Boiler => Room::Heating,
            self::Safety, self::Tank => Room::WaterHeater,
        };
    }

    public function label(): string
    {
        return $this->room()->label().' : '.match ($this) {
            self::Shower => 'douche',
            self::Toilet => 'WC',
            self::Basin => 'vasque et meuble',
            self::Tap => 'robinet',
            self::Drain => 'évacuation',
            self::Leak => 'tuyau qui fuit',
            self::Valve => 'compteur et robinet d’arrêt',
            self::ColdRadiator => 'radiateur froid',
            self::Radiator => 'radiateur',
            self::BoilerCare => 'réglages de la chaudière',
            self::Boiler => 'chaudière',
            self::Safety => 'groupe de sécurité',
            self::Tank => 'ballon',
        };
    }

    public function trans(TranslatorInterface $translator, ?string $locale = null): string
    {
        return $this->label();
    }
}
