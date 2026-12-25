<?php

namespace App\Controller\Admin;

use App\Entity\Intervention;
use App\Entity\User;
use EasyCorp\Bundle\EasyAdminBundle\Attribute\AdminRoute;
use EasyCorp\Bundle\EasyAdminBundle\Config\Action;
use EasyCorp\Bundle\EasyAdminBundle\Config\Actions;
use EasyCorp\Bundle\EasyAdminBundle\Config\Crud;
use EasyCorp\Bundle\EasyAdminBundle\Field\AssociationField;
use EasyCorp\Bundle\EasyAdminBundle\Field\BooleanField;
use EasyCorp\Bundle\EasyAdminBundle\Field\IntegerField;

/** @extends AbstractContentCrudController<Intervention> */
#[AdminRoute('/interventions', name: 'interventions')]
final class InterventionCrudController extends AbstractContentCrudController
{
    public function configureCrud(Crud $crud): Crud
    {
        return parent::configureCrud($crud)->setPageTitle(Crud::PAGE_INDEX, 'Interventions et prix')->setDefaultSort(['trade.position' => 'ASC', 'position' => 'ASC']);
    }

    public function configureActions(Actions $actions): Actions
    {
        // L'artisan règle ses prix sur l'écran « Mes prix ».
        return parent::configureActions($actions)->setPermissions([Action::INDEX => User::ROLE_ADMIN, Action::EDIT => User::ROLE_ADMIN]);
    }

    public function configureFields(string $pageName): iterable
    {
        yield AssociationField::new('trade', 'Métier')->setColumns(12);
        yield $this->text('name', 'Intervention');
        yield IntegerField::new('priceMin', 'Prix bas TTC (€)')->setColumns(6);
        yield IntegerField::new('priceMax', 'Prix haut TTC (€)')->setColumns(6);
        yield BooleanField::new('quoteOnly', 'Sur devis')->renderAsSwitch(false);
        yield $this->longText('factors', 'Ce qui fait varier le prix')->setRequired(false);
        yield IntegerField::new('position', 'Ordre')->setColumns(3);
        yield BooleanField::new('active', 'Affichée')->renderAsSwitch(false);
    }

    public static function getEntityFqcn(): string
    {
        return Intervention::class;
    }
}
