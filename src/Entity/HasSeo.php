<?php

namespace App\Entity;

use Doctrine\ORM\Mapping as ORM;
use Symfony\Component\Validator\Constraints as Assert;

/** Référencement : facultatif, une valeur par défaut est calculée. */
trait HasSeo
{
    #[ORM\Column(length: 60, nullable: true)]
    #[Assert\Length(max: 60, maxMessage: 'Google coupe les titres de plus de {{ limit }} caractères.')]
    public ?string $seoTitle = null;

    #[ORM\Column(length: 155, nullable: true)]
    #[Assert\Length(max: 155, maxMessage: 'Google coupe les descriptions de plus de {{ limit }} caractères.')]
    public ?string $seoDescription = null;

    #[ORM\ManyToOne, ORM\JoinColumn(onDelete: 'SET NULL')]
    public ?Media $shareImage = null;
}
