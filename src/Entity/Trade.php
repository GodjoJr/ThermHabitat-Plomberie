<?php

namespace App\Entity;

use App\Enum\Room;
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
#[UniqueEntity('slug', message: 'Une autre page utilise déjà cette adresse.')]
#[UniqueEntity('room', message: 'Un autre métier utilise déjà cette pièce.', ignoreNull: true)]
#[Publishable]
class Trade implements Revisable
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

    #[ORM\Column(length: 200)]
    #[Assert\NotBlank(message: 'Ce champ est nécessaire.'), Assert\Length(max: 200, maxMessage: 'Utilisez {{ limit }} caractères au maximum.')]
    public ?string $summary = null;

    #[ORM\Column(type: Types::TEXT, nullable: false)]
    #[Assert\NotBlank(message: 'Ce champ est nécessaire.')]
    public ?string $intro = null;

    #[ORM\Column(length: 60)]
    #[Assert\NotBlank(message: 'Ce champ est nécessaire.'), Assert\Length(max: 60, maxMessage: 'Utilisez {{ limit }} caractères au maximum.')]
    public ?string $buttonLabel = null;

    #[ORM\ManyToOne, ORM\JoinColumn(onDelete: 'SET NULL')]
    public ?Media $image = null;

    #[ORM\Column(nullable: true, unique: true)]
    public ?Room $room = null;

    #[ORM\Column]
    public int $position = 0;

    #[ORM\Column]
    public bool $published = false;

    #[ORM\Column]
    public bool $emergency = false;

    /** @var Collection<int, TradeSection> */
    #[ORM\OneToMany(targetEntity: TradeSection::class, mappedBy: 'trade', cascade: ['persist'], orphanRemoval: true)]
    #[ORM\OrderBy(['position' => 'ASC', 'id' => 'ASC'])]
    #[Assert\Valid]
    public Collection $sections;

    /** @var Collection<int, TradeFaq> */
    #[ORM\OneToMany(targetEntity: TradeFaq::class, mappedBy: 'trade', cascade: ['persist'], orphanRemoval: true)]
    #[ORM\OrderBy(['position' => 'ASC', 'id' => 'ASC'])]
    #[Assert\Valid]
    public Collection $faqs;

    /** @var Collection<int, Intervention> */
    #[ORM\OneToMany(targetEntity: Intervention::class, mappedBy: 'trade')]
    #[ORM\OrderBy(['position' => 'ASC', 'id' => 'ASC'])]
    public Collection $interventions;

    public function __construct()
    {
        $this->sections = new ArrayCollection();
        $this->faqs = new ArrayCollection();
        $this->interventions = new ArrayCollection();
    }

    public function addSection(TradeSection $item): void
    {
        $item->trade = $this;
        $this->sections->add($item);
    }

    public function removeSection(TradeSection $item): void
    {
        $this->sections->removeElement($item);
    }

    public function addFaq(TradeFaq $item): void
    {
        $item->trade = $this;
        $this->faqs->add($item);
    }

    public function removeFaq(TradeFaq $item): void
    {
        $this->faqs->removeElement($item);
    }

    /** @return list<Intervention> Interventions affichées dans l'estimation */
    public function estimable(): array
    {
        return array_values($this->interventions->filter(static fn (Intervention $i) => $i->active && $i->hasPricingDecision())->toArray());
    }

    public function __toString(): string
    {
        return (string) $this->name;
    }
}
