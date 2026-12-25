<?php

namespace App\Entity;

use App\Enum\MediaOrigin;
use App\Enum\ProjectStage;
use Doctrine\ORM\Mapping as ORM;
use Symfony\Component\Validator\Constraints as Assert;
use Symfony\Component\Validator\Context\ExecutionContextInterface;

#[ORM\Entity]
class ProjectPhoto implements \Stringable
{
    #[ORM\Id, ORM\GeneratedValue, ORM\Column]
    public private(set) ?int $id = null;

    #[ORM\ManyToOne(inversedBy: 'photos'), ORM\JoinColumn(nullable: false, onDelete: 'CASCADE')]
    public ?Project $project = null;

    #[ORM\ManyToOne, ORM\JoinColumn(nullable: true, onDelete: 'CASCADE')]
    #[Assert\NotNull(message: 'Choisissez une photo.')]
    public ?Media $media = null;

    #[ORM\Column(length: 200, nullable: true)]
    #[Assert\Length(max: 200, maxMessage: 'Utilisez {{ limit }} caractères au maximum.')]
    public ?string $caption = null;

    #[ORM\Column(nullable: true)]
    public ?ProjectStage $stage = null;

    #[ORM\Column]
    public int $position = 0;

    #[Assert\Callback]
    public function validateOrigin(ExecutionContextInterface $context): void
    {
        if (MediaOrigin::FreeLicense === $this->media?->origin && true !== $this->project?->isDemo) {
            $context->buildViolation('Un chantier se montre avec vos propres photos, pas avec une image libre de droits.')->atPath('media')->addViolation();
        }
    }

    public function __toString(): string
    {
        return (string) ($this->caption ?? $this->media);
    }
}
