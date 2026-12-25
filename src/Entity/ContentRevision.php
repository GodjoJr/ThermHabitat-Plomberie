<?php

namespace App\Entity;

use Doctrine\DBAL\Types\Types;
use Doctrine\ORM\Mapping as ORM;

#[ORM\Entity]
#[ORM\Index(columns: ['content_class', 'content_id'])]
class ContentRevision
{
    #[ORM\Id, ORM\GeneratedValue, ORM\Column]
    public private(set) ?int $id = null;

    /** @param array<string, mixed> $data */
    public function __construct(
        #[ORM\Column(length: 60)] public private(set) string $contentClass,
        #[ORM\Column] public private(set) int $contentId,
        #[ORM\Column(length: 200)] public private(set) string $label,
        #[ORM\Column(type: Types::JSON)] public private(set) array $data,
        #[ORM\Column] public private(set) \DateTimeImmutable $createdAt,
        #[ORM\Column(length: 180, nullable: true)] public private(set) ?string $author = null,
    ) {
    }
}
