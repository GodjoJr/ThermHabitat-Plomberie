<?php

namespace App\Entity;

use App\Enum\PageKey;
use App\Revision\Revisable;
use App\Validator\Publishable;
use Doctrine\DBAL\Types\Types;
use Doctrine\ORM\Mapping as ORM;
use Symfony\Component\Validator\Constraints as Assert;

#[ORM\Entity]
#[Publishable]
class Page implements Revisable
{
    #[ORM\Id, ORM\GeneratedValue, ORM\Column]
    public private(set) ?int $id = null;

    use HasSeo;

    #[ORM\Column(name: 'page_key', unique: true)]
    public PageKey $key = PageKey::Contact;

    #[ORM\Column(length: 150)]
    #[Assert\NotBlank(message: 'Ce champ est nécessaire.'), Assert\Length(max: 150, maxMessage: 'Utilisez {{ limit }} caractères au maximum.')]
    public ?string $title = null;

    #[ORM\Column(type: Types::TEXT, nullable: true)]
    public ?string $intro = null;

    #[ORM\Column(type: Types::TEXT, nullable: true)]
    public ?string $body = null;

    #[ORM\ManyToOne, ORM\JoinColumn(onDelete: 'SET NULL')]
    public ?Media $image = null;

    public function __toString(): string
    {
        return $this->key->label();
    }
}
