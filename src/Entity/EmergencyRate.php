<?php

namespace App\Entity;

use App\Revision\Revisable;
use Doctrine\ORM\Mapping as ORM;
use Symfony\Component\Validator\Constraints as Assert;

/** Tarif de dépannage à afficher en ligne. */
#[ORM\Entity]
class EmergencyRate implements Revisable
{
    #[ORM\Id, ORM\GeneratedValue, ORM\Column]
    public private(set) ?int $id = null;

    #[ORM\Column(length: 120)]
    #[Assert\NotBlank(message: 'Ce champ est nécessaire.'), Assert\Length(max: 120, maxMessage: 'Utilisez {{ limit }} caractères au maximum.')]
    public ?string $label = null;

    /** Montant TTC en euros, centimes compris */
    #[ORM\Column(type: 'decimal', precision: 8, scale: 2, nullable: true)]
    #[Assert\PositiveOrZero(message: 'Indiquez un montant positif.')]
    public ?string $amount = null;

    /** Unité ou condition : par heure, forfait, rayon… */
    #[ORM\Column(length: 200, nullable: true)]
    #[Assert\Length(max: 200, maxMessage: 'Utilisez {{ limit }} caractères au maximum.')]
    public ?string $details = null;

    #[ORM\Column]
    public int $position = 0;

    #[ORM\Column]
    public bool $isDemo = false;

    public function __toString(): string
    {
        return (string) $this->label;
    }
}
