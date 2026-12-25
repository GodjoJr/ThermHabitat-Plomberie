<?php

namespace App\Content;

use App\Entity\City;
use App\Entity\Project;
use App\Entity\Trade;
use Doctrine\ORM\EntityManagerInterface;

/** Crée l'adresse d'une page si elle est vide, sans jamais reprendre celle d'une autre. */
final readonly class SlugMaker
{
    public function __construct(private EntityManagerInterface $em)
    {
    }

    public function fill(Trade|City|Project $content): void
    {
        if ('' !== (string) $content->slug) {
            return;
        }
        $base = $content::slugify((string) $content) ?: 'page';
        $slug = $base;
        for ($i = 2; $this->isTaken($content, $slug); ++$i) {
            $slug = "$base-$i";
        }
        $content->slug = $slug;
    }

    private function isTaken(Trade|City|Project $content, string $slug): bool
    {
        $query = $this->em->createQuery('SELECT COUNT(c.id) FROM '.$content::class.' c WHERE c.slug = :slug AND c.id != :id');

        return $query->setParameters(['slug' => $slug, 'id' => $content->id ?? 0])->getSingleScalarResult() > 0;
    }
}
