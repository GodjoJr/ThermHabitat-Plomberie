<?php

namespace App\Entity;

use App\Enum\SceneSpot;
use Doctrine\DBAL\Types\Types;
use Doctrine\ORM\Mapping as ORM;
use Symfony\Component\Validator\Constraints as Assert;

#[ORM\Entity]
class TradeSection implements \Stringable
{
    #[ORM\Id, ORM\GeneratedValue, ORM\Column]
    public private(set) ?int $id = null;

    #[ORM\ManyToOne(inversedBy: 'sections'), ORM\JoinColumn(nullable: false, onDelete: 'CASCADE')]
    public ?Trade $trade = null;

    #[ORM\Column(length: 150)]
    #[Assert\NotBlank(message: 'Ce champ est nécessaire.'), Assert\Length(max: 150, maxMessage: 'Utilisez {{ limit }} caractères au maximum.')]
    public ?string $title = null;

    #[ORM\Column(type: Types::TEXT, nullable: false)]
    #[Assert\NotBlank(message: 'Ce champ est nécessaire.')]
    public ?string $body = null;

    #[ORM\ManyToOne, ORM\JoinColumn(onDelete: 'SET NULL')]
    public ?Media $image = null;

    /** Élément du dessin mis en avant quand on choisit cette partie. */
    #[ORM\Column(length: 30, nullable: true)]
    public ?SceneSpot $spot = null;

    #[ORM\Column]
    public int $position = 0;

    public function __toString(): string
    {
        return (string) $this->title;
    }
}
