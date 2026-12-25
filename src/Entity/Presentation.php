<?php

namespace App\Entity;

use App\Enum\MediaOrigin;
use App\Revision\Revisable;
use App\Validator\Publishable;
use Doctrine\DBAL\Types\Types;
use Doctrine\ORM\Mapping as ORM;
use Symfony\Component\Validator\Constraints as Assert;
use Symfony\Component\Validator\Context\ExecutionContextInterface;

/** L'artisan se présente : un bloc sur l'accueil et la page Contact, et la page « À propos ». */
#[ORM\Entity]
#[Publishable]
class Presentation implements Revisable
{
    use HasSeo;

    #[ORM\Id, ORM\GeneratedValue, ORM\Column]
    public private(set) ?int $id = null;

    #[ORM\Column(length: 60, nullable: true)]
    #[Assert\Length(max: 60, maxMessage: 'Utilisez {{ limit }} caractères au maximum.')]
    public ?string $firstName = null;

    #[ORM\ManyToOne, ORM\JoinColumn(onDelete: 'SET NULL')]
    public ?Media $image = null;

    /** Quelques phrases, pour l'accueil et la page Contact */
    #[ORM\Column(type: Types::TEXT, nullable: true)]
    #[Assert\Length(max: 500, maxMessage: 'Restez sous {{ limit }} caractères : la suite va dans « Votre histoire ».')]
    public ?string $summary = null;

    #[ORM\Column(length: 150)]
    #[Assert\NotBlank(message: 'Ce champ est nécessaire.'), Assert\Length(max: 150, maxMessage: 'Utilisez {{ limit }} caractères au maximum.')]
    public string $title = 'Votre plombier à Clermont-Ferrand et alentours';

    #[ORM\Column(type: Types::TEXT, nullable: true)]
    public ?string $body = null;

    /** Une par ligne */
    #[ORM\Column(type: Types::TEXT, nullable: true)]
    public ?string $qualifications = null;

    #[ORM\Column]
    public bool $published = false;

    #[ORM\Column]
    public bool $isDemo = false;

    /**
     * Champs qui contiennent encore le texte d'exemple.
     *
     * @return list<'firstName'|'summary'|'body'|'qualifications'>
     */
    public function exampleFields(): array
    {
        return array_values(array_filter(
            ['firstName', 'summary', 'body', 'qualifications'],
            fn (string $field) => 'Prénom' === $this->$field || str_contains((string) $this->$field, 'Exemple'),
        ));
    }

    /** @return list<string> */
    public function qualificationList(): array
    {
        return array_values(array_filter(array_map(trim(...), explode("\n", (string) $this->qualifications))));
    }

    #[Assert\Callback]
    public function validatePhoto(ExecutionContextInterface $context): void
    {
        if (MediaOrigin::FreeLicense === $this->image?->origin) {
            $context->buildViolation('Choisissez une vraie photo de vous : une image libre de droits tromperait vos clients.')->atPath('image')->addViolation();
        }
    }

    public function __toString(): string
    {
        return 'Ma présentation';
    }
}
