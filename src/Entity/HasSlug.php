<?php

namespace App\Entity;

use Doctrine\ORM\Mapping as ORM;
use Symfony\Component\String\Slugger\AsciiSlugger;
use Symfony\Component\Validator\Constraints as Assert;

/** Dernière partie de l'adresse de la page, créée à partir du nom si elle est vide. */
trait HasSlug
{
    #[ORM\Column(length: 120, unique: true)]
    #[Assert\Regex('/^[a-z0-9]+(-[a-z0-9]+)*$/', message: 'Utilisez seulement des minuscules, des chiffres et des tirets.')]
    public ?string $slug = null;

    #[ORM\PrePersist]
    public function ensureSlug(): void
    {
        $this->slug = $this->slug ?: self::slugify((string) $this);
    }

    public static function slugify(string $text): string
    {
        return (new AsciiSlugger('fr'))->slug(str_replace(['’', "'"], '-', $text))->lower()->truncate(100)->trimEnd('-')->toString();
    }
}
