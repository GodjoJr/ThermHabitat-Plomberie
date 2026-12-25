<?php

namespace App\Controller\Admin;

use App\Audience\VisitCounter;
use App\Audience\VisitEvent;
use EasyCorp\Bundle\EasyAdminBundle\Attribute\AdminRoute;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Response;

final class ResultsController extends AbstractController
{
    #[AdminRoute('/resultats', name: 'results', options: ['methods' => ['GET']])]
    public function __invoke(VisitCounter $counter): Response
    {
        return $this->render('admin/results.html.twig', [
            'events' => VisitEvent::cases(), 'totals' => $counter->totals(), 'before' => $counter->totals(ago: 30), 'rows' => $counter->byPage(), 'names' => $counter->pages(),
        ]);
    }
}
