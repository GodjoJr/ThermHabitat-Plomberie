<?php

namespace App\Controller\Site;

use App\Content\SiteContent;
use App\Enum\PageKey;
use App\Seo\PageUrls;
use Symfony\Component\DependencyInjection\Attribute\Autowire;
use Symfony\Component\EventDispatcher\Attribute\AsEventListener;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpKernel\Event\ResponseEvent;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Routing\Generator\UrlGeneratorInterface;

/** Ce que les moteurs de recherche peuvent lire. Rien tant que le site n'est pas officiellement en ligne. */
final readonly class RobotsController
{
    public function __construct(#[Autowire(env: 'bool:SITE_INDEXABLE')] private bool $indexable)
    {
    }

    #[Route('/robots.txt', name: 'robots', methods: ['GET'])]
    public function robots(UrlGeneratorInterface $router): Response
    {
        $text = $this->indexable
            ? "User-agent: *\nDisallow: /gestion\nDisallow: /devis\n\nSitemap: ".$router->generate('sitemap', [], UrlGeneratorInterface::ABSOLUTE_URL)."\n"
            : "User-agent: *\nDisallow: /\n";

        return new Response($text, headers: ['Content-Type' => 'text/plain; charset=utf-8']);
    }

    #[Route('/sitemap.xml', name: 'sitemap', methods: ['GET'])]
    public function sitemap(SiteContent $site, PageUrls $urls): Response
    {
        $projects = $site->projects();
        $pages = array_map($site->page(...), array_filter(PageKey::cases(), static fn (PageKey $key) => PageKey::Projects !== $key || [] !== $projects));
        $xml = new \SimpleXMLElement('<?xml version="1.0" encoding="UTF-8"?><urlset xmlns="http://www.sitemaps.org/schemas/sitemap/0.9"/>');
        foreach ([$site->home(), ...array_filter([$site->about()]), ...$site->trades(), ...$site->cities(), ...$projects, ...$pages] as $content) {
            $xml->addChild('url')?->addChild('loc', htmlspecialchars($urls->url($content, true)));
        }

        return new Response((string) $xml->asXML(), headers: ['Content-Type' => 'application/xml; charset=utf-8']);
    }

    #[AsEventListener]
    public function onResponse(ResponseEvent $event): void
    {
        if (!$this->indexable) {
            $event->getResponse()->headers->set('X-Robots-Tag', 'noindex, nofollow');
        }
    }
}
