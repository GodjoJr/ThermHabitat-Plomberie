<?php

namespace App\Controller\Admin;

use App\Entity\HomeContent;
use EasyCorp\Bundle\EasyAdminBundle\Attribute\AdminRoute;
use EasyCorp\Bundle\EasyAdminBundle\Field\FormField;

/** @extends AbstractContentCrudController<HomeContent> */
#[AdminRoute('/accueil', name: 'home_content')]
final class HomeContentCrudController extends AbstractContentCrudController
{
    protected const SINGLE = true;

    public function configureFields(string $pageName): iterable
    {
        yield FormField::addFieldset('Ouverture');
        yield $this->text('heroTitle', 'Titre principal');
        yield $this->text('heroText', 'Phrase sous le titre');
        yield FormField::addFieldset('Présentation');
        yield $this->text('introTitle', 'Titre');
        yield $this->richText('introText', 'Texte');
        yield $this->image('introImage', 'Image');
        yield FormField::addFieldset('Estimation');
        yield $this->text('estimateTitle', 'Titre');
        yield $this->longText('estimateText', 'Texte');
        yield FormField::addFieldset('Comment ça se passe');
        yield $this->text('stepsTitle', 'Titre');
        foreach (range(1, 4) as $i) {
            yield $this->text("step{$i}Title", "Étape $i : titre");
            yield $this->longText("step{$i}Text", "Étape $i : texte");
        }
        yield FormField::addFieldset('Chantiers et avis');
        yield $this->text('projectsTitle', 'Titre des chantiers');
        yield $this->text('reviewsTitle', 'Titre des avis');
        yield FormField::addFieldset('Zone d’intervention');
        yield $this->text('areaTitle', 'Titre');
        yield $this->richText('areaText', 'Texte');
        yield $this->image('areaImage', 'Image');
        yield from $this->seoFields();
    }

    public static function getEntityFqcn(): string
    {
        return HomeContent::class;
    }
}
