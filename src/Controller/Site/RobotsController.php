<?php

namespace App\Controller\Site;

use App\Content\SiteContent;
use App\Entity\ContentRevision;
use App\Entity\Project;
use App\Enum\PageKey;
use App\Seo\PageUrls;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Component\DependencyInjection\Attribute\Autowire;
use Symfony\Component\EventDispatcher\Attribute\AsEventListener;
use Symfony\Component\HttpFoundation\RedirectResponse;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpKernel\Event\RequestEvent;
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
    public function sitemap(SiteContent $site, PageUrls $urls, EntityManagerInterface $em): Response
    {
        $projects = $site->projects();
        $pages = array_map($site->page(...), array_filter(PageKey::cases(), static fn (PageKey $key) => PageKey::Projects !== $key || [] !== $projects));
        $xml = new \SimpleXMLElement('<?xml version="1.0" encoding="UTF-8"?><urlset xmlns="http://www.sitemaps.org/schemas/sitemap/0.9"/>');
        // Date de la dernière modification enregistrée au back-office, la seule que Google puisse croire.
        $dates = [];
        foreach ($em->createQuery('SELECT r.contentClass AS class, r.contentId AS id, MAX(r.createdAt) AS date FROM '.ContentRevision::class.' r GROUP BY r.contentClass, r.contentId')->getArrayResult() as $row) {
            $dates[$row['class'].$row['id']] = substr((string) $row['date'], 0, 10);
        }
        foreach ([$site->home(), ...array_filter([$site->about()]), ...$site->trades(), ...$site->cities(), ...array_filter($projects, static fn (Project $project) => !$project->isDemo), ...$pages] as $content) {
            $url = $xml->addChild('url');
            $url?->addChild('loc', htmlspecialchars($urls->url($content, true)));
            $date = $dates[(new \ReflectionClass($content))->getShortName().$content->id] ?? null;
            if (null !== $date) {
                $url?->addChild('lastmod', $date);
            }
        }

        return new Response((string) $xml->asXML(), headers: ['Content-Type' => 'application/xml; charset=utf-8']);
    }

    /** Une seule adresse par page : /index.php/contact mène à /contact. */
    #[AsEventListener(priority: 300)]
    public function onRequest(RequestEvent $event): void
    {
        $uri = $event->getRequest()->getRequestUri();
        if ($event->isMainRequest() && $event->getRequest()->isMethodCacheable() && preg_match('#^/index\.php(?:/|$|\?)#', $uri)) {
            $event->setResponse(new RedirectResponse('/'.ltrim(substr($uri, \strlen('/index.php')), '/'), 301));
        }
    }

    #[AsEventListener]
    public function onResponse(ResponseEvent $event): void
    {
        if (!$this->indexable) {
            $event->getResponse()->headers->set('X-Robots-Tag', 'noindex, nofollow');
        }
    }
}
