<?php

namespace App\Entity;

use App\Revision\Revisable;
use App\Validator\Publishable;
use Doctrine\DBAL\Types\Types;
use Doctrine\ORM\Mapping as ORM;
use Symfony\Component\Validator\Constraints as Assert;

#[ORM\Entity]
#[Publishable]
class HomeContent implements Revisable
{
    #[ORM\Id, ORM\GeneratedValue, ORM\Column]
    public private(set) ?int $id = null;

    use HasSeo;

    #[ORM\Column(length: 120)]
    #[Assert\NotBlank(message: 'Ce champ est nécessaire.'), Assert\Length(max: 120, maxMessage: 'Utilisez {{ limit }} caractères au maximum.')]
    public ?string $heroTitle = null;

    #[ORM\Column(length: 200)]
    #[Assert\NotBlank(message: 'Ce champ est nécessaire.'), Assert\Length(max: 200, maxMessage: 'Utilisez {{ limit }} caractères au maximum.')]
    public ?string $heroText = null;

    #[ORM\Column(length: 120)]
    #[Assert\NotBlank(message: 'Ce champ est nécessaire.'), Assert\Length(max: 120, maxMessage: 'Utilisez {{ limit }} caractères au maximum.')]
    public ?string $introTitle = null;

    #[ORM\Column(type: Types::TEXT, nullable: false)]
    #[Assert\NotBlank(message: 'Ce champ est nécessaire.')]
    public ?string $introText = null;

    #[ORM\ManyToOne, ORM\JoinColumn(onDelete: 'SET NULL')]
    public ?Media $introImage = null;

    #[ORM\Column(length: 120)]
    #[Assert\NotBlank(message: 'Ce champ est nécessaire.'), Assert\Length(max: 120, maxMessage: 'Utilisez {{ limit }} caractères au maximum.')]
    public ?string $estimateTitle = null;

    #[ORM\Column(length: 300)]
    #[Assert\NotBlank(message: 'Ce champ est nécessaire.'), Assert\Length(max: 300, maxMessage: 'Utilisez {{ limit }} caractères au maximum.')]
    public ?string $estimateText = null;

    #[ORM\Column(length: 120)]
    #[Assert\NotBlank(message: 'Ce champ est nécessaire.'), Assert\Length(max: 120, maxMessage: 'Utilisez {{ limit }} caractères au maximum.')]
    public ?string $stepsTitle = null;

    #[ORM\Column(length: 80)]
    #[Assert\NotBlank(message: 'Ce champ est nécessaire.'), Assert\Length(max: 80, maxMessage: 'Utilisez {{ limit }} caractères au maximum.')]
    public ?string $step1Title = null;

    #[ORM\Column(length: 300)]
    #[Assert\NotBlank(message: 'Ce champ est nécessaire.'), Assert\Length(max: 300, maxMessage: 'Utilisez {{ limit }} caractères au maximum.')]
    public ?string $step1Text = null;

    #[ORM\Column(length: 80)]
    #[Assert\NotBlank(message: 'Ce champ est nécessaire.'), Assert\Length(max: 80, maxMessage: 'Utilisez {{ limit }} caractères au maximum.')]
    public ?string $step2Title = null;

    #[ORM\Column(length: 300)]
    #[Assert\NotBlank(message: 'Ce champ est nécessaire.'), Assert\Length(max: 300, maxMessage: 'Utilisez {{ limit }} caractères au maximum.')]
    public ?string $step2Text = null;

    #[ORM\Column(length: 80)]
    #[Assert\NotBlank(message: 'Ce champ est nécessaire.'), Assert\Length(max: 80, maxMessage: 'Utilisez {{ limit }} caractères au maximum.')]
    public ?string $step3Title = null;

    #[ORM\Column(length: 300)]
    #[Assert\NotBlank(message: 'Ce champ est nécessaire.'), Assert\Length(max: 300, maxMessage: 'Utilisez {{ limit }} caractères au maximum.')]
    public ?string $step3Text = null;

    #[ORM\Column(length: 80)]
    #[Assert\NotBlank(message: 'Ce champ est nécessaire.'), Assert\Length(max: 80, maxMessage: 'Utilisez {{ limit }} caractères au maximum.')]
    public ?string $step4Title = null;

    #[ORM\Column(length: 300)]
    #[Assert\NotBlank(message: 'Ce champ est nécessaire.'), Assert\Length(max: 300, maxMessage: 'Utilisez {{ limit }} caractères au maximum.')]
    public ?string $step4Text = null;

    #[ORM\Column(length: 120)]
    #[Assert\NotBlank(message: 'Ce champ est nécessaire.'), Assert\Length(max: 120, maxMessage: 'Utilisez {{ limit }} caractères au maximum.')]
    public ?string $projectsTitle = null;

    #[ORM\Column(length: 120)]
    #[Assert\NotBlank(message: 'Ce champ est nécessaire.'), Assert\Length(max: 120, maxMessage: 'Utilisez {{ limit }} caractères au maximum.')]
    public ?string $reviewsTitle = null;

    #[ORM\Column(length: 120)]
    #[Assert\NotBlank(message: 'Ce champ est nécessaire.'), Assert\Length(max: 120, maxMessage: 'Utilisez {{ limit }} caractères au maximum.')]
    public ?string $areaTitle = null;

    #[ORM\Column(type: Types::TEXT, nullable: false)]
    #[Assert\NotBlank(message: 'Ce champ est nécessaire.')]
    public ?string $areaText = null;

    #[ORM\ManyToOne, ORM\JoinColumn(onDelete: 'SET NULL')]
    public ?Media $areaImage = null;

    /** @return list<array{title: ?string, text: ?string}> */
    public function steps(): array
    {
        return [
            ['title' => $this->step1Title, 'text' => $this->step1Text],
            ['title' => $this->step2Title, 'text' => $this->step2Text],
            ['title' => $this->step3Title, 'text' => $this->step3Text],
            ['title' => $this->step4Title, 'text' => $this->step4Text],
        ];
    }

    public function __toString(): string
    {
        return 'Page d’accueil';
    }
}
