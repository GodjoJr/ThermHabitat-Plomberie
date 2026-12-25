<?php

namespace App\Entity;

use App\Enum\MediaOrigin;
use Doctrine\DBAL\Types\Types;
use Doctrine\ORM\Mapping as ORM;
use Symfony\Component\Validator\Constraints as Assert;
use Symfony\Component\Validator\Context\ExecutionContextInterface;

#[ORM\Entity]
class Media
{
    #[ORM\Id, ORM\GeneratedValue, ORM\Column]
    public private(set) ?int $id = null;

    /** Dossier des variantes, dans public/medias/ */
    #[ORM\Column(length: 40, unique: true)]
    public string $token = '';

    #[ORM\Column(length: 200)]
    #[Assert\NotBlank(message: 'Ce champ est nécessaire.'), Assert\Length(max: 200, maxMessage: 'Utilisez {{ limit }} caractères au maximum.')]
    public ?string $alt = null;

    #[ORM\Column]
    public int $width = 0;

    #[ORM\Column]
    public int $height = 0;

    /** @var list<int> */
    #[ORM\Column(type: Types::JSON)]
    public array $widths = [];

    /** Partie importante de l'image, en pourcentage. */
    #[ORM\Column]
    #[Assert\Range(min: 0, max: 100)]
    public int $focalX = 50;

    #[ORM\Column]
    #[Assert\Range(min: 0, max: 100)]
    public int $focalY = 50;

    #[ORM\Column]
    public MediaOrigin $origin = MediaOrigin::Own;

    #[ORM\Column(length: 150, nullable: true)]
    #[Assert\Length(max: 150, maxMessage: 'Utilisez {{ limit }} caractères au maximum.')]
    public ?string $author = null;

    #[ORM\Column(length: 100, nullable: true)]
    #[Assert\Length(max: 100, maxMessage: 'Utilisez {{ limit }} caractères au maximum.')]
    public ?string $license = null;

    #[ORM\Column(length: 500, nullable: true)]
    #[Assert\Url(message: 'Indiquez une adresse complète, avec https://.', requireTld: true)]
    public ?string $licenseUrl = null;

    #[ORM\Column(length: 500, nullable: true)]
    #[Assert\Url(message: 'Indiquez une adresse complète, avec https://.', requireTld: true)]
    public ?string $sourceUrl = null;

    #[ORM\Column]
    public \DateTimeImmutable $createdAt;

    public function __construct()
    {
        $this->createdAt = new \DateTimeImmutable();
    }

    #[Assert\Callback]
    public function validateLicense(ExecutionContextInterface $context): void
    {
        if (MediaOrigin::FreeLicense !== $this->origin) {
            return;
        }
        foreach (['author' => 'l’auteur', 'license' => 'la licence', 'sourceUrl' => 'l’adresse d’origine'] as $field => $label) {
            if (null === $this->$field || '' === $this->$field) {
                $context->buildViolation("Pour une image libre de droits, indiquez $label.")->atPath($field)->addViolation();
            }
        }
    }

    /** Classe CSS du point d'intérêt, arrondi à 10 % près. */
    public function focusClass(): string
    {
        return \sprintf('focus-%d-%d', round($this->focalX / 10), round($this->focalY / 10));
    }

    public function path(int $width, string $format = 'webp'): string
    {
        return "/medias/$this->token/$width.$format";
    }

    public function thumbnail(): string
    {
        return [] === $this->widths ? '' : $this->path($this->widths[0]);
    }

    public function __toString(): string
    {
        return (string) $this->alt;
    }
}
