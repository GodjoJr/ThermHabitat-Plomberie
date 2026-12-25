<?php

namespace App\Content;

use App\Entity\BusinessInfo;
use App\Entity\City;
use App\Entity\EmergencyRate;
use App\Entity\HomeContent;
use App\Entity\Intervention;
use App\Entity\Media;
use App\Entity\Page;
use App\Entity\Project;
use App\Entity\Review;
use App\Entity\SiteSettings;
use App\Entity\Trade;
use App\Enum\MediaOrigin;
use App\Enum\PageKey;
use App\Media\MediaUsage;
use Doctrine\ORM\EntityManagerInterface;

/** Contenus publiés, dans l'ordre choisi au back-office. */
final class SiteContent
{
    /** @var array<class-string, object> contenus remplacés le temps d'un aperçu */
    private array $overrides = [];

    public function __construct(private readonly EntityManagerInterface $em, private readonly MediaUsage $usage)
    {
    }

    public function override(object $content): void
    {
        $this->overrides[$content::class] = $content;
    }

    public function business(): BusinessInfo
    {
        return $this->single(BusinessInfo::class);
    }

    public function settings(): SiteSettings
    {
        return $this->single(SiteSettings::class);
    }

    public function home(): HomeContent
    {
        return $this->single(HomeContent::class);
    }

    public function page(PageKey $key): Page
    {
        $page = $this->em->getRepository(Page::class)->findOneBy(['key' => $key]);
        if (null === $page) {
            $page = new Page();
            $page->key = $key;
            $page->title = $key->label();
        }

        return $page;
    }

    /** @return list<Trade> */
    public function trades(): array
    {
        return $this->em->getRepository(Trade::class)->findBy(['published' => true], ['position' => 'ASC', 'id' => 'ASC']);
    }

    public function trade(string $slug): ?Trade
    {
        return $this->em->getRepository(Trade::class)->findOneBy(['slug' => $slug, 'published' => true]);
    }

    /** @return list<City> */
    public function cities(): array
    {
        return $this->em->getRepository(City::class)->findBy(['published' => true], ['position' => 'ASC', 'id' => 'ASC']);
    }

    public function city(string $slug): ?City
    {
        return $this->em->getRepository(City::class)->findOneBy(['slug' => $slug, 'published' => true]);
    }

    /**
     * @param array{trade?: Trade, city?: City} $criteria
     *
     * @return list<Project>
     */
    public function projects(array $criteria = [], ?int $limit = null): array
    {
        return $this->em->getRepository(Project::class)->findBy($criteria + ['published' => true], ['completedOn' => 'DESC', 'id' => 'DESC'], $limit);
    }

    public function project(string $slug): ?Project
    {
        return $this->em->getRepository(Project::class)->findOneBy(['slug' => $slug, 'published' => true]);
    }

    /** @return list<Review> */
    public function reviews(int $limit = 6): array
    {
        return $this->em->getRepository(Review::class)->findBy(['published' => true], ['givenOn' => 'DESC'], $limit);
    }

    /** @return list<EmergencyRate> */
    public function emergencyRates(): array
    {
        return array_values(array_filter(
            $this->em->getRepository(EmergencyRate::class)->findBy([], ['position' => 'ASC', 'id' => 'ASC']),
            static fn (EmergencyRate $rate) => null !== $rate->amount,
        ));
    }

    /** Vrai tant qu'un prix, un chantier ou un téléphone d'exemple est affiché. */
    public function hasDemo(): bool
    {
        foreach ([BusinessInfo::class, Intervention::class, EmergencyRate::class, Project::class] as $class) {
            if ($this->em->getRepository($class)->count(['isDemo' => true]) > 0) {
                return true;
            }
        }

        return false;
    }

    /** @return list<Media> images libres de droits utilisées sur le site, à créditer */
    public function creditedMedia(): array
    {
        return array_values(array_filter(
            $this->em->getRepository(Media::class)->findBy(['origin' => MediaOrigin::FreeLicense], ['alt' => 'ASC']),
            fn (Media $media) => [] !== $this->usage->find($media),
        ));
    }

    /**
     * @template T of object
     *
     * @param class-string<T> $class
     *
     * @return T
     */
    private function single(string $class): object
    {
        /** @var T|null $override */
        $override = $this->overrides[$class] ?? null;

        return $override ?? $this->em->getRepository($class)->findOneBy([]) ?? new $class();
    }
}
