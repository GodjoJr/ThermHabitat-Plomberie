<?php

namespace App\Controller\Site;

use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;

final class FaviconController extends AbstractController
{
    #[Route('/icone.svg', name: 'favicon', methods: ['GET'])]
    public function __invoke(): Response
    {
        $response = $this->render('site/icon.svg.twig');
        $response->headers->set('Content-Type', 'image/svg+xml');

        return $response->setPublic()->setMaxAge(3600);
    }
}
