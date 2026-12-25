<?php

namespace App\Controller\Admin;

use App\Entity\SiteSettings;
use App\Entity\User;
use EasyCorp\Bundle\EasyAdminBundle\Attribute\AdminRoute;
use EasyCorp\Bundle\EasyAdminBundle\Config\Action;
use EasyCorp\Bundle\EasyAdminBundle\Config\Actions;
use EasyCorp\Bundle\EasyAdminBundle\Field\EmailField;
use EasyCorp\Bundle\EasyAdminBundle\Field\FormField;
use Symfony\Component\Security\Http\Attribute\IsGranted;

/** @extends AbstractContentCrudController<SiteSettings> */
#[IsGranted(User::ROLE_ADMIN)]
#[AdminRoute('/reglages', name: 'settings')]
final class SiteSettingsCrudController extends AbstractContentCrudController
{
    protected const SINGLE = true;

    public function configureActions(Actions $actions): Actions
    {
        return parent::configureActions($actions)->setPermissions([Action::INDEX => User::ROLE_ADMIN, Action::EDIT => User::ROLE_ADMIN]);
    }

    public function configureFields(string $pageName): iterable
    {
        yield FormField::addFieldset('Entreprise');
        yield $this->text('companyName', 'Nom de l’entreprise')->setRequired(false)->setHelp('Pour une entreprise individuelle : prénom, nom et « EI ».');
        yield $this->text('ownerName', 'Responsable de la publication')->setRequired(false);
        yield $this->text('legalStatus', 'Statut juridique')->setRequired(false)->setHelp('Avec le capital, pour une société.');
        yield $this->text('siret', 'SIRET')->setRequired(false);
        yield $this->text('registration', 'Immatriculation')->setRequired(false)->setHelp('Registre national des entreprises.');
        yield $this->text('vatNumber', 'TVA')->setRequired(false)->setHelp('Numéro, ou mention d’exonération.');
        yield $this->text('legalAddress', 'Adresse légale')->setRequired(false)->setHelp('Affichée uniquement dans les mentions légales.');
        yield $this->longText('insurance', 'Assurance décennale')->setRequired(false)->setHelp('Assureur, numéro de contrat et zone couverte.');
        yield $this->longText('mediator', 'Médiateur de la consommation')->setRequired(false)->setHelp('Nom, adresse et site internet.');
        yield $this->longText('host', 'Hébergeur')->setRequired(false);
        yield FormField::addFieldset('E-mails');
        yield EmailField::new('notificationEmail', 'Adresse qui reçoit les demandes de devis')->setColumns(12)->setRequired(false);
        yield EmailField::new('publicEmail', 'Adresse affichée sur le site')->setColumns(12)->setRequired(false);
    }

    public static function getEntityFqcn(): string
    {
        return SiteSettings::class;
    }
}
