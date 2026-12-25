<?php

namespace App\Audience;

/** Ce que le site compte. Aucune information sur la personne. */
enum VisitEvent: string
{
    case View = 'vue';
    case Call = 'appel';
    case Estimate = 'estimation';
    case Quote = 'demande';

    public function label(): string
    {
        return match ($this) {
            self::View => 'Pages vues',
            self::Call => 'Touches sur « Appeler »',
            self::Estimate => 'Prix consultés',
            self::Quote => 'Demandes de devis',
        };
    }
}
