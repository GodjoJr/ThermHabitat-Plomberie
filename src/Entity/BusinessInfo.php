<?php

namespace App\Entity;

use App\Revision\Revisable;
use Doctrine\DBAL\Types\Types;
use Doctrine\ORM\Mapping as ORM;
use Symfony\Component\Validator\Constraints as Assert;

/** Informations que l’artisan modifie lui-même. */
#[ORM\Entity]
class BusinessInfo implements Revisable
{
    #[ORM\Id, ORM\GeneratedValue, ORM\Column]
    public private(set) ?int $id = null;

    #[ORM\Column(length: 20, nullable: true)]
    #[Assert\Regex('/^0[1-9]( ?\d{2}){4}$/', message: 'Indiquez un numéro à dix chiffres, par exemple 04 73 00 00 00.')]
    public ?string $phone = null;

    #[ORM\Column(type: Types::TEXT, nullable: true)]
    public ?string $hours = null;

    #[ORM\Column(type: Types::TEXT, nullable: true)]
    public ?string $notice = null;

    #[ORM\Column]
    public bool $isDemo = false;

    /** Numéro réservé à la fiction par l'Arcep, utilisé dans les exemples. */
    public function hasExamplePhone(): bool
    {
        return str_starts_with((string) preg_replace('/\D/', '', (string) $this->phone), '046571');
    }

    /** Numéro au format international, pour les liens. */
    public function phoneLink(): ?string
    {
        return null === $this->phone ? null : 'tel:+33'.substr((string) preg_replace('/\D/', '', $this->phone), 1);
    }

    public function __toString(): string
    {
        return 'Coordonnées et horaires';
    }
}
