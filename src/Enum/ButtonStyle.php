<?php

namespace App\Enum;

enum ButtonStyle: string
{
    case Classic = 'classique';
    case Water = 'eau';
    case Elbow = 'coude';

    public function label(): string
    {
        return match ($this) {
            self::Classic => 'Classique',
            self::Water => 'Le niveau d’eau',
            self::Elbow => 'Le coude',
        };
    }

    public function help(): string
    {
        return match ($this) {
            self::Classic => 'Un bloc uni, sobre.',
            self::Water => 'L’eau monte et remplit le bouton.',
            self::Elbow => 'Un tuyau souligne le texte et devient une flèche.',
        };
    }
}
