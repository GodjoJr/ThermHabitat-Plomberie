<?php

namespace App\Controller\Site;

use App\Content\SiteContent;
use App\Form\QuoteType;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;

final class HomeController extends AbstractController
{
    #[Route('/', name: 'home', methods: ['GET'])]
    public function __invoke(SiteContent $site): Response
    {
        return $this->render('site/home.html.twig', ['content' => $site->home(), 'form' => $this->createForm(QuoteType::class)]);
    }
}
