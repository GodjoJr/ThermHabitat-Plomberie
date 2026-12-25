<?php

namespace App\Controller\Site;

use App\Audience\VisitCounter;
use App\Audience\VisitEvent;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\DependencyInjection\Attribute\Autowire;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\RateLimiter\RateLimiterFactoryInterface;
use Symfony\Component\Routing\Attribute\Route;

final class AudienceController extends AbstractController
{
    /** Répond toujours 204 : le visiteur n'a rien à en savoir. */
    #[Route('/mesure', name: 'audience', methods: ['POST'])]
    public function __invoke(Request $request, VisitCounter $counter, #[Autowire(service: 'limiter.audience')] RateLimiterFactoryInterface $limiter): Response
    {
        $event = VisitEvent::tryFrom($request->request->getString('action'));
        $path = $request->request->getString('page');
        $sameSite = $request->headers->get('Origin') === $request->getSchemeAndHttpHost();
        // Les demandes sont comptées par le serveur, et les visites de l'équipe ne comptent pas.
        if (null !== $event && VisitEvent::Quote !== $event && $sameSite && null === $this->getUser()
            && $limiter->create($request->getClientIp())->consume()->isAccepted() && isset($counter->pages()[$path])) {
            $counter->add($event, $path);
        }

        return new Response(status: 204);
    }
}
