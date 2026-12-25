<?php

namespace App\Entity;

use App\Revision\Revisable;
use App\Validator\Publishable;
use Doctrine\Common\Collections\ArrayCollection;
use Doctrine\Common\Collections\Collection;
use Doctrine\DBAL\Types\Types;
use Doctrine\ORM\Mapping as ORM;
use Symfony\Bridge\Doctrine\Validator\Constraints\UniqueEntity;
use Symfony\Component\Validator\Constraints as Assert;

#[ORM\Entity]
#[ORM\HasLifecycleCallbacks]
#[UniqueEntity('slug', message: 'Un autre chantier utilise déjà cette adresse.')]
#[Publishable]
class Project implements Revisable
{
    #[ORM\Id, ORM\GeneratedValue, ORM\Column]
    public private(set) ?int $id = null;

    use HasSeo;
    use HasSlug;

    #[ORM\Column(length: 150)]
    #[Assert\Length(max: 150, maxMessage: 'Utilisez {{ limit }} caractères au maximum.')]
    public string $title = '';

    #[ORM\ManyToOne, ORM\JoinColumn(nullable: false)]
    #[Assert\NotNull(message: 'Choisissez un métier.')]
    public ?Trade $trade = null;

    #[ORM\ManyToOne, ORM\JoinColumn(onDelete: 'SET NULL')]
    public ?City $city = null;

    /** Commune, quand elle n’a pas sa propre page */
    #[ORM\Column(length: 80, nullable: true)]
    #[Assert\Length(max: 80, maxMessage: 'Utilisez {{ limit }} caractères au maximum.')]
    public ?string $town = null;

    #[ORM\Column(type: Types::TEXT, nullable: true)]
    public ?string $description = null;

    #[ORM\Column(type: Types::DATE_IMMUTABLE, nullable: true)]
    public ?\DateTimeImmutable $completedOn = null;

    #[ORM\Column]
    public bool $published = false;

    #[ORM\Column]
    public bool $isDemo = false;

    /** @var Collection<int, ProjectPhoto> */
    #[ORM\OneToMany(targetEntity: ProjectPhoto::class, mappedBy: 'project', cascade: ['persist'], orphanRemoval: true)]
    #[ORM\OrderBy(['position' => 'ASC', 'id' => 'ASC'])]
    #[Assert\Valid]
    public Collection $photos;

    public function __construct()
    {
        $this->photos = new ArrayCollection();
    }

    public function addPhoto(ProjectPhoto $item): void
    {
        $item->project = $this;
        $this->photos->add($item);
    }

    public function removePhoto(ProjectPhoto $item): void
    {
        $this->photos->removeElement($item);
    }

    public function place(): ?string
    {
        return $this->city->name ?? $this->town;
    }

    /** Titre et textes alternatifs proposés à partir du métier et de la commune. */
    public function fillDefaults(): void
    {
        $label = $this->trade?->name.(null === $this->place() ? '' : ' à '.$this->place());
        if ('' === trim($this->title)) {
            $this->title = $label;
        }
        foreach ($this->photos as $photo) {
            if (null !== $photo->media && '' === (string) $photo->media->alt) {
                $photo->media->alt = $label;
            }
        }
    }

    public function __toString(): string
    {
        return $this->title;
    }
}
