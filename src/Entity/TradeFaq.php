<?php

namespace App\Entity;

use Doctrine\DBAL\Types\Types;
use Doctrine\ORM\Mapping as ORM;
use Symfony\Component\Validator\Constraints as Assert;

#[ORM\Entity]
class TradeFaq implements \Stringable
{
    #[ORM\Id, ORM\GeneratedValue, ORM\Column]
    public private(set) ?int $id = null;

    #[ORM\ManyToOne(inversedBy: 'faqs'), ORM\JoinColumn(nullable: false, onDelete: 'CASCADE')]
    public ?Trade $trade = null;

    #[ORM\Column(length: 200)]
    #[Assert\NotBlank(message: 'Ce champ est nécessaire.'), Assert\Length(max: 200, maxMessage: 'Utilisez {{ limit }} caractères au maximum.')]
    public ?string $question = null;

    #[ORM\Column(type: Types::TEXT, nullable: false)]
    #[Assert\NotBlank(message: 'Ce champ est nécessaire.')]
    public ?string $answer = null;

    #[ORM\Column]
    public int $position = 0;

    public function __toString(): string
    {
        return (string) $this->question;
    }
}
