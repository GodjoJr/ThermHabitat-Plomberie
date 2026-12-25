<?php

namespace App\Controller\Admin;

use App\Entity\BusinessInfo;
use EasyCorp\Bundle\EasyAdminBundle\Attribute\AdminRoute;

/** @extends AbstractContentCrudController<BusinessInfo> */
#[AdminRoute('/coordonnees', name: 'business')]
final class BusinessInfoCrudController extends AbstractContentCrudController
{
    protected const SINGLE = true;

    public function configureFields(string $pageName): iterable
    {
        yield $this->text('phone', 'Téléphone')->setHelp('Il apparaît sur toutes les pages. Exemple : 04 73 00 00 00.');
        yield $this->longText('hours', 'Horaires')->setRequired(false)->setHelp('Une ligne par jour ou par période.');
        yield $this->longText('notice', 'Message temporaire')->setRequired(false)->setHelp('Affiché en haut du site, pour des congés par exemple. Laissez vide pour ne rien afficher.');
    }

    public static function getEntityFqcn(): string
    {
        return BusinessInfo::class;
    }
}
