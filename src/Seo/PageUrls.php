<?php

namespace App\Seo;

use App\Entity\City;
use App\Entity\HomeContent;
use App\Entity\Page;
use App\Entity\Presentation;
use App\Entity\Project;
use App\Entity\Trade;
use Symfony\Component\Routing\Generator\UrlGeneratorInterface;
use Twig\Attribute\AsTwigFunction;

/** Adresse publique d'un contenu. */
final readonly class PageUrls
{
    public function __construct(private UrlGeneratorInterface $router)
    {
    }

    #[AsTwigFunction('content_url')]
    public function url(object $content, bool $absolute = false): string
    {
        [$route, $parameters] = match (true) {
            $content instanceof HomeContent => ['home', []],
            $content instanceof Presentation => ['about', []],
            $content instanceof Trade => ['trade', ['slug' => $content->slug]],
            $content instanceof City => ['city', ['slug' => $content->slug]],
            $content instanceof Project => ['project', ['slug' => $content->slug]],
            $content instanceof Page => [$content->key->value, []],
            default => throw new \LogicException('Contenu sans page : '.$content::class),
        };

        return $this->router->generate($route, $parameters, $absolute ? UrlGeneratorInterface::ABSOLUTE_URL : UrlGeneratorInterface::ABSOLUTE_PATH);
    }
}
