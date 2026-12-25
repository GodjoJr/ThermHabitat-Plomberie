<?php

namespace App\Controller\Admin;

use App\Entity\Presentation;
use EasyCorp\Bundle\EasyAdminBundle\Attribute\AdminRoute;
use EasyCorp\Bundle\EasyAdminBundle\Field\BooleanField;

/** @extends AbstractContentCrudController<Presentation> */
#[AdminRoute('/presentation', name: 'presentation')]
final class PresentationCrudController extends AbstractContentCrudController
{
    protected const SINGLE = true;

    public function configureFields(string $pageName): iterable
    {
        yield BooleanField::new('published', 'En ligne')->renderAsSwitch(false)->setHelp('Décochez pour retirer votre présentation de tout le site.');
        yield $this->text('firstName', 'Votre prénom')->setRequired(false);
        yield $this->image('image', 'Votre photo')->setHelp('Une photo simple, en tenue de travail et à la lumière du jour. Sans photo, un dessin la remplace.');
        yield $this->longText('summary', 'En quelques phrases')->setRequired(false)->setHelp('Affiché sur l’accueil et la page Contact. Depuis quand faites-vous ce métier ? Qu’est-ce qui compte pour vous sur un chantier ?');
        yield $this->text('title', 'Titre de la page À propos');
        yield $this->richText('body', 'Votre histoire')->setRequired(false)->setHelp('Affiché sur la page À propos : votre parcours, votre façon de travailler, votre secteur.');
        yield $this->longText('qualifications', 'Assurance et qualifications')->setRequired(false)->setHelp('Une par ligne. N’indiquez que ce que vous pouvez prouver, avec le nom de l’assureur ou de l’organisme.');
        yield from $this->seoFields();
    }

    public static function getEntityFqcn(): string
    {
        return Presentation::class;
    }
}
