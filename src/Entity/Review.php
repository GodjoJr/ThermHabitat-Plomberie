<?php

namespace App\Entity;

use App\Revision\Revisable;
use Doctrine\DBAL\Types\Types;
use Doctrine\ORM\Mapping as ORM;
use Symfony\Component\Validator\Constraints as Assert;

#[ORM\Entity]
class Review implements Revisable
{
    #[ORM\Id, ORM\GeneratedValue, ORM\Column]
    public private(set) ?int $id = null;

    #[ORM\Column(length: 80)]
    #[Assert\NotBlank(message: 'Ce champ est nécessaire.'), Assert\Length(max: 80, maxMessage: 'Utilisez {{ limit }} caractères au maximum.')]
    public ?string $author = null;

    #[ORM\Column(type: Types::TEXT, nullable: false)]
    #[Assert\NotBlank(message: 'Ce champ est nécessaire.')]
    public ?string $body = null;

    #[ORM\Column]
    #[Assert\Range(min: 1, max: 5, notInRangeMessage: 'La note va de 1 à 5.')]
    public int $rating = 5;

    /** Google, par exemple */
    #[ORM\Column(length: 80)]
    #[Assert\NotBlank(message: 'Ce champ est nécessaire.'), Assert\Length(max: 80, maxMessage: 'Utilisez {{ limit }} caractères au maximum.')]
    public ?string $source = null;

    #[ORM\Column(type: Types::DATE_IMMUTABLE)]
    #[Assert\NotNull(message: 'Indiquez la date de l’avis.')]
    public ?\DateTimeImmutable $givenOn = null;

    #[ORM\Column(length: 500, nullable: true)]
    #[Assert\Url(message: 'Indiquez une adresse complète, avec https://.', requireTld: true)]
    public ?string $url = null;

    #[ORM\Column]
    public bool $published = false;

    public function __toString(): string
    {
        return \sprintf('Avis de %s', $this->author);
    }
}
