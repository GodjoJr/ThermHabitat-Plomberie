<?php

namespace App\Entity;

use App\Revision\Revisable;
use Doctrine\ORM\Mapping as ORM;
use Symfony\Component\Validator\Constraints as Assert;
use Symfony\Component\Validator\Context\ExecutionContextInterface;

#[ORM\Entity]
class Intervention implements Revisable
{
    #[ORM\Id, ORM\GeneratedValue, ORM\Column]
    public private(set) ?int $id = null;

    #[ORM\ManyToOne(inversedBy: 'interventions'), ORM\JoinColumn(nullable: false, onDelete: 'CASCADE')]
    #[Assert\NotNull(message: 'Choisissez un métier.')]
    public ?Trade $trade = null;

    #[ORM\Column(length: 120)]
    #[Assert\NotBlank(message: 'Ce champ est nécessaire.'), Assert\Length(max: 120, maxMessage: 'Utilisez {{ limit }} caractères au maximum.')]
    public ?string $name = null;

    /** Prix TTC en euros */
    #[ORM\Column(nullable: true)]
    #[Assert\Positive(message: 'Indiquez un prix supérieur à zéro.')]
    public ?int $priceMin = null;

    #[ORM\Column(nullable: true)]
    #[Assert\Positive(message: 'Indiquez un prix supérieur à zéro.')]
    public ?int $priceMax = null;

    /** Choix explicite de ne pas afficher de prix */
    #[ORM\Column]
    public bool $quoteOnly = false;

    /** Ce qui fait varier le prix */
    #[ORM\Column(length: 300, nullable: true)]
    #[Assert\Length(max: 300, maxMessage: 'Utilisez {{ limit }} caractères au maximum.')]
    public ?string $factors = null;

    #[ORM\Column]
    public int $position = 0;

    #[ORM\Column]
    public bool $active = true;

    #[ORM\Column]
    public bool $isDemo = false;

    #[Assert\Callback]
    public function validatePrices(ExecutionContextInterface $context): void
    {
        if ((null === $this->priceMin) !== (null === $this->priceMax)) {
            $context->buildViolation('Indiquez les deux prix, ou aucun.')->atPath(null === $this->priceMin ? 'priceMin' : 'priceMax')->addViolation();
        } elseif (null !== $this->priceMin && $this->priceMin >= $this->priceMax) {
            $context->buildViolation('Le prix haut doit dépasser le prix bas.')->atPath('priceMax')->addViolation();
        }
    }

    public function hasRange(): bool
    {
        return !$this->quoteOnly && null !== $this->priceMin && null !== $this->priceMax;
    }

    public function hasPricingDecision(): bool
    {
        return $this->quoteOnly || $this->hasRange();
    }

    public function priceLabel(): string
    {
        if (!$this->hasRange()) {
            return 'Sur devis';
        }
        $format = static fn (int $euros) => number_format($euros, 0, ',', "\u{202F}")."\u{00A0}€";

        return \sprintf('Entre %s et %s', $format((int) $this->priceMin), $format((int) $this->priceMax));
    }

    public function __toString(): string
    {
        return (string) $this->name;
    }
}
