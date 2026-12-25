<?php

namespace App\Security;

use Symfony\Component\Validator\Constraint;
use Symfony\Component\Validator\Constraints as Assert;

final class PasswordRules
{
    /** @return list<Constraint> */
    public static function constraints(): array
    {
        return [
            new Assert\NotBlank(message: 'Choisissez un mot de passe.'),
            new Assert\Length(min: 12, max: 200, minMessage: 'Utilisez au moins {{ limit }} caractères.'),
            new Assert\NotCompromisedPassword(message: 'Ce mot de passe a déjà été divulgué. Choisissez-en un autre.', skipOnError: true),
        ];
    }
}
