<?php

namespace App\Entity;

use App\Revision\Revisable;
use App\Validator\Publishable;
use Doctrine\DBAL\Types\Types;
use Doctrine\ORM\Mapping as ORM;
use Symfony\Bridge\Doctrine\Validator\Constraints\UniqueEntity;
use Symfony\Component\Validator\Constraints as Assert;

#[ORM\Entity]
#[ORM\HasLifecycleCallbacks]
#[UniqueEntity('slug', message: 'Une autre page utilise déjà cette adresse.')]
#[Publishable]
class City implements Revisable
{
    #[ORM\Id, ORM\GeneratedValue, ORM\Column]
    public private(set) ?int $id = null;

    use HasSeo;
    use HasSlug;

    #[ORM\Column(length: 80)]
    #[Assert\NotBlank(message: 'Ce champ est nécessaire.'), Assert\Length(max: 80, maxMessage: 'Utilisez {{ limit }} caractères au maximum.')]
    public ?string $name = null;

    #[ORM\Column(length: 150)]
    #[Assert\NotBlank(message: 'Ce champ est nécessaire.'), Assert\Length(max: 150, maxMessage: 'Utilisez {{ limit }} caractères au maximum.')]
    public ?string $title = null;

    #[ORM\Column(type: Types::TEXT, nullable: false)]
    #[Assert\NotBlank(message: 'Ce champ est nécessaire.')]
    public ?string $intro = null;

    #[ORM\Column(type: Types::TEXT, nullable: false)]
    #[Assert\NotBlank(message: 'Ce champ est nécessaire.')]
    public ?string $body = null;

    #[ORM\ManyToOne, ORM\JoinColumn(onDelete: 'SET NULL')]
    public ?Media $image = null;

    #[ORM\Column(length: 200, nullable: true)]
    #[Assert\Length(max: 200, maxMessage: 'Utilisez {{ limit }} caractères au maximum.')]
    public ?string $source = null;

    #[ORM\Column]
    public int $position = 0;

    #[ORM\Column]
    public bool $published = false;

    public function __toString(): string
    {
        return (string) $this->name;
    }
}
