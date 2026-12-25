<?php

namespace App\Controller\Admin;

use App\Entity\ProjectPhoto;
use App\Enum\ProjectStage;
use EasyCorp\Bundle\EasyAdminBundle\Attribute\AdminRoute;
use EasyCorp\Bundle\EasyAdminBundle\Config\Action;
use EasyCorp\Bundle\EasyAdminBundle\Config\Actions;
use EasyCorp\Bundle\EasyAdminBundle\Field\ChoiceField;

/** @extends AbstractContentCrudController<ProjectPhoto> */
#[AdminRoute('/chantiers-photos', name: 'project_photos')]
final class ProjectPhotoCrudController extends AbstractContentCrudController
{
    // Écran utilisé seulement à l'intérieur d'un chantier
    public function configureActions(Actions $actions): Actions
    {
        return $actions->disable(Action::INDEX, Action::NEW, Action::EDIT, Action::DELETE, Action::DETAIL);
    }

    public function configureFields(string $pageName): iterable
    {
        yield $this->image('media', 'Photo');
        yield $this->text('caption', 'Légende (facultatif)')->setRequired(false);
        yield ChoiceField::new('stage', 'Moment du chantier (facultatif)')->setFormTypeOption('choice_label', static fn (ProjectStage $s) => $s->label())->setRequired(false)->setColumns(12);
    }

    public static function getEntityFqcn(): string
    {
        return ProjectPhoto::class;
    }
}
