<?php

namespace App\Entity;

use App\Enum\EmailState;
use App\Enum\QuoteStatus;
use Doctrine\Common\Collections\ArrayCollection;
use Doctrine\Common\Collections\Collection;
use Doctrine\DBAL\Types\Types;
use Doctrine\ORM\Mapping as ORM;
use Symfony\Component\Validator\Constraints as Assert;

#[ORM\Entity]
#[ORM\Index(columns: ['last_contact_at'])]
class QuoteRequest implements \Stringable
{
    public const MAX_PHOTOS = 3;

    #[ORM\Id, ORM\GeneratedValue, ORM\Column]
    public private(set) ?int $id = null;

    /** Identifiant du formulaire : un double envoi ne crée qu'une demande. */
    #[ORM\Column(length: 36, unique: true)]
    public ?string $submissionKey = '';

    #[ORM\ManyToOne, ORM\JoinColumn(onDelete: 'SET NULL')]
    public ?Intervention $intervention = null;

    /** Ce que le client a vu, recopié pour ne pas changer avec les prix. */
    #[ORM\Column(length: 220, nullable: true)]
    public ?string $interventionLabel = null;

    #[ORM\Column(length: 100, nullable: true)]
    public ?string $seenPrice = null;

    #[ORM\Column(length: 100)]
    #[Assert\NotBlank(message: 'Indiquez votre nom.'), Assert\Length(max: 100, maxMessage: 'Utilisez {{ limit }} caractères au maximum.')]
    public ?string $name = null;

    #[ORM\Column(length: 20)]
    #[Assert\NotBlank(message: 'Indiquez un numéro de téléphone.')]
    public ?string $phone = null;

    #[ORM\Column(length: 180, nullable: true)]
    #[Assert\Email(mode: Assert\Email::VALIDATION_MODE_STRICT, message: 'Vérifiez votre adresse e-mail, par exemple nom@exemple.fr.'), Assert\Length(max: 180)]
    public ?string $email = null;

    #[ORM\Column(length: 100)]
    #[Assert\NotBlank(message: 'Indiquez la commune des travaux.'), Assert\Length(max: 100, maxMessage: 'Utilisez {{ limit }} caractères au maximum.')]
    public ?string $town = null;

    #[ORM\Column(type: Types::TEXT)]
    #[Assert\NotBlank(message: 'Décrivez votre besoin en quelques mots.'), Assert\Length(max: 3000, maxMessage: 'Utilisez {{ limit }} caractères au maximum.')]
    public ?string $message = null;

    #[ORM\Column]
    public QuoteStatus $status = QuoteStatus::New;

    #[ORM\Column]
    public EmailState $emailState = EmailState::Pending;

    #[ORM\Column]
    public \DateTimeImmutable $createdAt;

    /** Sert à la suppression automatique, trois ans plus tard. */
    #[ORM\Column]
    public \DateTimeImmutable $lastContactAt;

    #[ORM\Column]
    public bool $isDemo = false;

    /** @var Collection<int, QuoteRequestPhoto> */
    #[ORM\OneToMany(targetEntity: QuoteRequestPhoto::class, mappedBy: 'request', cascade: ['persist'], orphanRemoval: true)]
    public Collection $photos;

    public function __construct()
    {
        $this->photos = new ArrayCollection();
        $this->createdAt = $this->lastContactAt = \Symfony\Component\Clock\now();
    }

    public function chooseIntervention(?Intervention $intervention): void
    {
        $this->intervention = $intervention;
        $this->interventionLabel = null === $intervention ? null : $intervention->trade?->name.' : '.$intervention->name;
        $this->seenPrice = $intervention?->priceLabel();
    }

    public function phoneDisplay(): string
    {
        return trim(chunk_split('0'.substr((string) $this->phone, 3), 2, ' '));
    }

    public function __toString(): string
    {
        return \sprintf('Demande de %s', $this->name);
    }
}
