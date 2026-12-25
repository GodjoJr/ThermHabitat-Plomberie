<?php

namespace App\Entity;

use App\Enum\ButtonStyle;
use App\Enum\Theme;
use Doctrine\DBAL\Types\Types;
use Doctrine\ORM\Mapping as ORM;
use Symfony\Component\Validator\Constraints as Assert;

#[ORM\Entity]
class SiteSettings implements \Stringable
{
    #[ORM\Id, ORM\GeneratedValue, ORM\Column]
    public private(set) ?int $id = null;

    #[ORM\Column]
    public Theme $theme = Theme::Eau;

    #[ORM\Column(length: 20, options: ['default' => 'classique'])]
    public ButtonStyle $buttonStyle = ButtonStyle::Classic;

    #[ORM\Column(length: 150, nullable: true)]
    #[Assert\Length(max: 150, maxMessage: 'Utilisez {{ limit }} caractères au maximum.')]
    public ?string $companyName = null;

    /** Forme juridique et capital le cas échéant */
    #[ORM\Column(length: 150, nullable: true)]
    #[Assert\Length(max: 150, maxMessage: 'Utilisez {{ limit }} caractères au maximum.')]
    public ?string $legalStatus = null;

    /** Directeur de la publication */
    #[ORM\Column(length: 150, nullable: true)]
    #[Assert\Length(max: 150, maxMessage: 'Utilisez {{ limit }} caractères au maximum.')]
    public ?string $ownerName = null;

    #[ORM\Column(length: 20, nullable: true)]
    #[Assert\Length(max: 20, maxMessage: 'Utilisez {{ limit }} caractères au maximum.')]
    public ?string $siret = null;

    /** Registre national des entreprises */
    #[ORM\Column(length: 150, nullable: true)]
    #[Assert\Length(max: 150, maxMessage: 'Utilisez {{ limit }} caractères au maximum.')]
    public ?string $registration = null;

    #[ORM\Column(length: 150, nullable: true)]
    #[Assert\Length(max: 150, maxMessage: 'Utilisez {{ limit }} caractères au maximum.')]
    public ?string $vatNumber = null;

    /** Affichée uniquement dans les mentions légales */
    #[ORM\Column(length: 255, nullable: true)]
    #[Assert\Length(max: 255, maxMessage: 'Utilisez {{ limit }} caractères au maximum.')]
    public ?string $legalAddress = null;

    #[ORM\Column(type: Types::TEXT, nullable: true)]
    public ?string $insurance = null;

    #[ORM\Column(type: Types::TEXT, nullable: true)]
    public ?string $mediator = null;

    #[ORM\Column(type: Types::TEXT, nullable: true)]
    public ?string $host = null;

    #[ORM\Column(length: 180, nullable: true)]
    #[Assert\Email(message: 'Cette adresse e-mail n’est pas valide.')]
    public ?string $notificationEmail = null;

    #[ORM\Column(length: 180, nullable: true)]
    #[Assert\Email(message: 'Cette adresse e-mail n’est pas valide.')]
    public ?string $publicEmail = null;

    public function __toString(): string
    {
        return 'Réglages du site';
    }
}
