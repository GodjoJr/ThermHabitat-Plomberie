<?php

namespace App\Entity;

use App\Audience\VisitEvent;
use Doctrine\DBAL\Types\Types;
use Doctrine\ORM\Mapping as ORM;

/** Un total par jour, par page et par action : ni adresse IP, ni appareil, ni identifiant. */
#[ORM\Entity]
#[ORM\UniqueConstraint(columns: ['day', 'event', 'path'])]
class DailyCount
{
    #[ORM\Id, ORM\GeneratedValue, ORM\Column]
    public private(set) ?int $id = null;

    public function __construct(
        #[ORM\Column(type: Types::DATE_IMMUTABLE)] public private(set) \DateTimeImmutable $day,
        #[ORM\Column(length: 20)] public private(set) VisitEvent $event,
        #[ORM\Column(length: 190)] public private(set) string $path,
        #[ORM\Column] public private(set) int $total = 0,
    ) {
    }
}
