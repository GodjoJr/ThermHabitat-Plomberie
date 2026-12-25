<?php

namespace App\Seo;

use App\Content\SiteContent;
use App\Entity\City;
use App\Entity\HomeContent;
use App\Entity\Page;
use App\Entity\Presentation;
use App\Entity\Project;
use App\Entity\Trade;
use App\Enum\PageKey;
use Symfony\Component\Routing\Generator\UrlGeneratorInterface;
use Twig\Attribute\AsTwigFunction;

/** Données lues par Google. Jamais d'adresse postale ni de note calculée à partir de nos propres avis. */
final readonly class StructuredData
{
    public function __construct(private SiteContent $site, private PageUrls $urls, private UrlGeneratorInterface $router)
    {
    }

    /** @return list<array<string, mixed>> */
    public function for(HomeContent|Trade|City|Project|Page|Presentation $content): array
    {
        $home = $this->router->generate('home', [], UrlGeneratorInterface::ABSOLUTE_URL);
        $business = $this->site->business();
        $about = $this->site->about();
        $image = $this->site->home()->areaImage;
        $data = [array_filter([
            '@type' => 'Plumber',
            '@id' => $home.'#entreprise',
            'name' => 'ThermHabitat Plomberie',
            'url' => $home,
            'logo' => $home.'icone.svg',
            'telephone' => null === $business->phoneLink() ? null : substr($business->phoneLink(), 4),
            'email' => $this->site->settings()->publicEmail,
            'image' => null === $image ? null : rtrim($home, '/').$image->path($image->width > 1600 ? 1600 : $image->width, 'jpg'),
            'employee' => null === $about || $about->isDemo || null === $about->firstName ? null : ['@type' => 'Person', 'name' => $about->firstName, 'jobTitle' => 'Artisan plombier'],
            'address' => ['@type' => 'PostalAddress', 'addressRegion' => 'Puy-de-Dôme', 'addressCountry' => 'FR'],
            'areaServed' => [
                ['@type' => 'AdministrativeArea', 'name' => 'Puy-de-Dôme'],
                ['@type' => 'City', 'name' => 'Clermont-Ferrand'],
                ...array_map(static fn (City $city) => ['@type' => 'City', 'name' => $city->name], $this->site->cities()),
            ],
        ], static fn (mixed $v) => null !== $v)];

        // Nom que Google affiche au-dessus de l'adresse du site
        if ($content instanceof HomeContent) {
            $data[] = ['@type' => 'WebSite', '@id' => $home.'#site', 'name' => 'ThermHabitat Plomberie', 'alternateName' => 'ThermHabitat', 'url' => $home, 'inLanguage' => 'fr', 'publisher' => ['@id' => $home.'#entreprise']];
        }
        if ($content instanceof Trade) {
            $data[] = ['@type' => 'Service', 'name' => $content->name, 'description' => $content->summary, 'url' => $this->urls->url($content, true), 'provider' => ['@id' => $home.'#entreprise'], 'areaServed' => ['@type' => 'AdministrativeArea', 'name' => 'Puy-de-Dôme']];
        }
        if ($content instanceof City) {
            $data[] = ['@type' => 'Service', 'name' => 'Plomberie et chauffage à '.$content->name, 'serviceType' => 'Plomberie', 'url' => $this->urls->url($content, true), 'provider' => ['@id' => $home.'#entreprise'], 'areaServed' => ['@type' => 'City', 'name' => $content->name]];
        }
        if (!$content instanceof HomeContent) {
            $data[] = ['@type' => 'BreadcrumbList', 'itemListElement' => array_map(
                static fn (array $crumb, int $i) => ['@type' => 'ListItem', 'position' => $i + 1, 'name' => $crumb['name'], 'item' => $crumb['url']],
                $crumbs = $this->breadcrumbs($content),
                array_keys($crumbs),
            )];
        }

        return $data;
    }

    /** @return list<array{name: string, url: string}> */
    #[AsTwigFunction('breadcrumbs')]
    public function breadcrumbs(Trade|City|Project|Page|Presentation $content): array
    {
        $crumbs = [['name' => 'Accueil', 'url' => $this->router->generate('home', [], UrlGeneratorInterface::ABSOLUTE_URL)]];
        $parent = match (true) {
            $content instanceof Project => PageKey::Projects,
            $content instanceof City => PageKey::Area,
            default => null,
        };
        if (null !== $parent) {
            $crumbs[] = ['name' => $parent->label(), 'url' => $this->urls->url($this->site->page($parent), true)];
        }
        $crumbs[] = ['name' => match (true) {
            $content instanceof Page => $content->key->label(),
            $content instanceof Presentation => 'À propos',
            default => (string) $content,
        }, 'url' => $this->urls->url($content, true)];

        return $crumbs;
    }

    #[AsTwigFunction('structured_data', isSafe: ['html'])]
    public function json(HomeContent|Trade|City|Project|Page|Presentation $content): string
    {
        return json_encode(['@context' => 'https://schema.org', '@graph' => $this->for($content)], \JSON_UNESCAPED_UNICODE | \JSON_HEX_TAG | \JSON_HEX_AMP | \JSON_THROW_ON_ERROR);
    }
}
