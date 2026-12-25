<?php

namespace App\Controller\Admin;

use App\Entity\EmergencyRate;
use App\Entity\User;
use EasyCorp\Bundle\EasyAdminBundle\Attribute\AdminRoute;
use EasyCorp\Bundle\EasyAdminBundle\Config\Action;
use EasyCorp\Bundle\EasyAdminBundle\Config\Actions;
use EasyCorp\Bundle\EasyAdminBundle\Config\Crud;
use EasyCorp\Bundle\EasyAdminBundle\Field\IntegerField;
use EasyCorp\Bundle\EasyAdminBundle\Field\NumberField;

/** @extends AbstractContentCrudController<EmergencyRate> */
#[AdminRoute('/tarifs-depannage', name: 'emergency_rates')]
final class EmergencyRateCrudController extends AbstractContentCrudController
{
    public function configureCrud(Crud $crud): Crud
    {
        return parent::configureCrud($crud)->setPageTitle(Crud::PAGE_INDEX, 'Tarifs de dépannage')->setDefaultSort(['position' => 'ASC']);
    }

    public function configureActions(Actions $actions): Actions
    {
        return parent::configureActions($actions)->setPermissions([Action::INDEX => User::ROLE_ADMIN, Action::EDIT => User::ROLE_ADMIN]);
    }

    public function configureFields(string $pageName): iterable
    {
        yield $this->text('label', 'Tarif');
        yield NumberField::new('amount', 'Montant TTC (€)')->setNumDecimals(2)->setStoredAsString()->setColumns(6)->setRequired(false);
        yield $this->text('details', 'Unité ou condition')->setRequired(false);
        yield IntegerField::new('position', 'Ordre')->setColumns(3);
    }

    public static function getEntityFqcn(): string
    {
        return EmergencyRate::class;
    }
}
