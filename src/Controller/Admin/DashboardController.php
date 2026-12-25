<?php

namespace App\Controller\Admin;

use App\Audience\VisitCounter;
use App\Entity\QuoteRequest;
use App\Entity\User;
use App\Enum\QuoteStatus;
use Doctrine\ORM\EntityManagerInterface;
use EasyCorp\Bundle\EasyAdminBundle\Attribute\AdminDashboard;
use EasyCorp\Bundle\EasyAdminBundle\Config\Assets;
use EasyCorp\Bundle\EasyAdminBundle\Config\Crud;
use EasyCorp\Bundle\EasyAdminBundle\Config\Dashboard;
use EasyCorp\Bundle\EasyAdminBundle\Config\MenuItem;
use EasyCorp\Bundle\EasyAdminBundle\Controller\AbstractDashboardController;
use Symfony\Component\HttpFoundation\Response;

#[AdminDashboard(routePath: '/gestion', routeName: 'admin', routes: [
    'new' => ['routePath' => '/ajouter'],
    'edit' => ['routePath' => '/{entityId}/modifier'],
    'delete' => ['routePath' => '/{entityId}/supprimer'],
])]
final class DashboardController extends AbstractDashboardController
{
    public function __construct(private readonly EntityManagerInterface $em, private readonly VisitCounter $counter)
    {
    }

    public function index(): Response
    {
        return $this->render('admin/dashboard.html.twig', ['new_quotes' => $this->newQuotes(), 'totals' => $this->counter->totals()]);
    }

    public function configureDashboard(): Dashboard
    {
        return Dashboard::new()->setTitle('ThermHabitat Plomberie')->setFaviconPath('/icone.svg')->disableDarkMode();
    }

    public function configureAssets(): Assets
    {
        return Assets::new()->addCssFile('styles/admin.css')->addAssetMapperEntry('admin');
    }

    public function configureCrud(): Crud
    {
        return Crud::new()->setDateFormat('d MMMM y')->setTimezone('Europe/Paris');
    }

    public function configureMenuItems(): iterable
    {
        yield MenuItem::linkToDashboard('Accueil', 'fa fa-house');
        $new = $this->newQuotes();
        yield MenuItem::linkTo(QuoteRequestCrudController::class, 'Demandes de devis', 'fa fa-envelope')->setBadge($new > 0 ? $new : false, 'danger');
        yield MenuItem::linkTo(ProjectCrudController::class, 'Chantiers', 'fa fa-camera');
        yield MenuItem::linkToRoute('Mes prix', 'fa fa-euro-sign', 'admin_prices');
        yield MenuItem::linkToRoute('Résultats', 'fa fa-chart-simple', 'admin_results');
        yield MenuItem::linkTo(ReviewCrudController::class, 'Avis de clients', 'fa fa-star');
        yield MenuItem::linkTo(BusinessInfoCrudController::class, 'Téléphone et horaires', 'fa fa-phone');

        yield MenuItem::linkTo(PresentationCrudController::class, 'Ma présentation', 'fa fa-user');

        yield MenuItem::section('Textes et images');
        yield MenuItem::linkTo(HomeContentCrudController::class, 'Page d’accueil', 'fa fa-file-lines');
        yield MenuItem::linkTo(TradeCrudController::class, 'Métiers', 'fa fa-wrench');
        yield MenuItem::linkTo(CityCrudController::class, 'Villes', 'fa fa-location-dot');
        yield MenuItem::linkTo(PageCrudController::class, 'Autres pages', 'fa fa-copy');
        yield MenuItem::linkTo(MediaCrudController::class, 'Images', 'fa fa-image');

        yield MenuItem::section('Administration')->setPermission(User::ROLE_ADMIN);
        yield MenuItem::linkToRoute('Couleurs et boutons', 'fa fa-palette', 'admin_themes')->setPermission(User::ROLE_ADMIN);
        yield MenuItem::linkTo(InterventionCrudController::class, 'Interventions', 'fa fa-list')->setPermission(User::ROLE_ADMIN);
        yield MenuItem::linkTo(EmergencyRateCrudController::class, 'Tarifs de dépannage', 'fa fa-list')->setPermission(User::ROLE_ADMIN);
        yield MenuItem::linkTo(SiteSettingsCrudController::class, 'Réglages', 'fa fa-gear')->setPermission(User::ROLE_ADMIN);
        yield MenuItem::linkTo(UserCrudController::class, 'Comptes', 'fa fa-users')->setPermission(User::ROLE_ADMIN);

        yield MenuItem::section();
        yield MenuItem::linkToUrl('Voir le site', 'fa fa-arrow-up-right-from-square', '/')->setLinkTarget('_blank');
    }

    private function newQuotes(): int
    {
        return $this->em->getRepository(QuoteRequest::class)->count(['status' => QuoteStatus::New]);
    }
}
