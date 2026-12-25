<?php

namespace App\Entity;

use Doctrine\ORM\Mapping as ORM;

/** Ancienne adresse d'une page, redirigée vers la nouvelle. */
#[ORM\Entity]
class Redirect
{
    #[ORM\Id, ORM\GeneratedValue, ORM\Column]
    public private(set) ?int $id = null;

    public function __construct(
        #[ORM\Column(length: 190, unique: true)] public private(set) string $fromPath,
        #[ORM\Column(length: 190)] public string $toPath,
    ) {
    }
}
