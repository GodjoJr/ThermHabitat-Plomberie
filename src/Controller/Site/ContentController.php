<?php

namespace App\Controller\Site;

use App\Content\SiteContent;
use App\Enum\PageKey;
use App\Form\QuoteType;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;

final class ContentController extends AbstractController
{
    public function __construct(private readonly SiteContent $site)
    {
    }

    #[Route('/estimation', name: 'estimate', defaults: ['key' => PageKey::Estimate->value], methods: ['GET'])]
    #[Route('/realisations', name: 'projects', defaults: ['key' => PageKey::Projects->value], methods: ['GET'])]
    #[Route('/zone-intervention', name: 'area', defaults: ['key' => PageKey::Area->value], methods: ['GET'])]
    #[Route('/contact', name: 'contact', defaults: ['key' => PageKey::Contact->value], methods: ['GET'])]
    #[Route('/mentions-legales', name: 'legal', defaults: ['key' => PageKey::Legal->value], methods: ['GET'])]
    #[Route('/confidentialite', name: 'privacy', defaults: ['key' => PageKey::Privacy->value], methods: ['GET'])]
    public function page(PageKey $key): Response
    {
        if (PageKey::Projects === $key && [] === $this->site->projects(limit: 1)) {
            throw $this->createNotFoundException();
        }

        return $this->render('site/'.$key->value.'.html.twig', ['content' => $this->site->page($key)] + $this->form());
    }

    #[Route('/a-propos', name: 'about', methods: ['GET'])]
    public function about(): Response
    {
        return $this->render('site/about.html.twig', ['content' => $this->site->about() ?? throw $this->createNotFoundException()]);
    }

    #[Route('/realisations/{slug}', name: 'project', requirements: ['slug' => '[a-z0-9-]+'], methods: ['GET'])]
    public function project(string $slug): Response
    {
        return $this->render('site/project.html.twig', ['content' => $this->site->project($slug) ?? throw $this->createNotFoundException()]);
    }

    #[Route('/plombier-{slug}', name: 'city', requirements: ['slug' => '[a-z0-9-]+'], methods: ['GET'])]
    public function city(string $slug): Response
    {
        return $this->render('site/city.html.twig', ['content' => $this->site->city($slug) ?? throw $this->createNotFoundException()] + $this->form());
    }

    #[Route('/{slug}', name: 'trade', requirements: ['slug' => '[a-z0-9-]+'], methods: ['GET'], priority: -10)]
    public function trade(string $slug): Response
    {
        return $this->render('site/trade.html.twig', ['content' => $this->site->trade($slug) ?? throw $this->createNotFoundException()] + $this->form());
    }

    /** @return array<string, mixed> */
    private function form(): array
    {
        return ['form' => $this->createForm(QuoteType::class)];
    }
}
