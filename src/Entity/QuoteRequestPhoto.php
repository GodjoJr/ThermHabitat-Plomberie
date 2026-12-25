<?php

namespace App\Entity;

use Doctrine\ORM\Mapping as ORM;

/** Photo privée d'un client, lisible uniquement au back-office. */
#[ORM\Entity]
class QuoteRequestPhoto
{
    #[ORM\Id, ORM\GeneratedValue, ORM\Column]
    public private(set) ?int $id = null;

    public function __construct(
        #[ORM\ManyToOne(inversedBy: 'photos'), ORM\JoinColumn(nullable: false, onDelete: 'CASCADE')]
        public private(set) QuoteRequest $request,
        /** Dossier de l'image dans storage/devis/ */
        #[ORM\Column(length: 40, unique: true)]
        public private(set) string $token,
        #[ORM\Column]
        public private(set) int $width,
    ) {
    }
}
