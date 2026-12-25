<?php

namespace App\Controller\Admin;

use App\Entity\Project;
use EasyCorp\Bundle\EasyAdminBundle\Attribute\AdminRoute;
use EasyCorp\Bundle\EasyAdminBundle\Config\Action;
use EasyCorp\Bundle\EasyAdminBundle\Config\Actions;
use EasyCorp\Bundle\EasyAdminBundle\Config\Crud;
use EasyCorp\Bundle\EasyAdminBundle\Field\AssociationField;
use EasyCorp\Bundle\EasyAdminBundle\Field\BooleanField;
use EasyCorp\Bundle\EasyAdminBundle\Field\CollectionField;
use EasyCorp\Bundle\EasyAdminBundle\Field\DateField;

/** @extends AbstractContentCrudController<Project> */
#[AdminRoute('/chantiers', name: 'projects')]
final class ProjectCrudController extends AbstractContentCrudController
{
    protected const ADMIN_CREATES = false;

    public function configureCrud(Crud $crud): Crud
    {
        return parent::configureCrud($crud)->setPageTitle(Crud::PAGE_INDEX, 'Chantiers')->setPageTitle(Crud::PAGE_NEW, 'Ajouter un chantier')->setDefaultSort(['id' => 'DESC']);
    }

    public function configureActions(Actions $actions): Actions
    {
        return parent::configureActions($actions)->update(Crud::PAGE_INDEX, Action::NEW, static fn (Action $a) => $a->setLabel('Ajouter un chantier'));
    }

    public function configureFields(string $pageName): iterable
    {
        yield CollectionField::new('photos', 'Photos')->useEntryCrudForm(ProjectPhotoCrudController::class)->setEntryIsComplex()->renderExpanded()->setColumns(12)->hideOnIndex()
            ->setHelp('La première photo sert de couverture.');
        yield AssociationField::new('trade', 'Métier')->setColumns(12);
        yield AssociationField::new('city', 'Ville')->setColumns(6)->setRequired(false)->setHelp('Si elle n’est pas dans la liste, écrivez-la à côté.');
        yield $this->text('town', 'Autre commune')->setRequired(false)->setColumns(6)->hideOnIndex();
        yield $this->longText('description', 'Description courte')->setRequired(false)->setHelp('Le problème de départ, ce que vous avez fait, le résultat.');
        yield $this->text('title', 'Titre')->setRequired(false)->setFormTypeOption('empty_data', '')->setHelp('Laissez vide : il sera créé avec le métier et la ville.');
        yield DateField::new('completedOn', 'Date de fin')->setColumns(6)->setRequired(false);
        yield BooleanField::new('published', 'En ligne')->renderAsSwitch(false);
        yield from $this->seoFields(true);
    }

    protected function beforeSave(object $entity): void
    {
        parent::beforeSave($entity);
        if ($entity instanceof Project) {
            $entity->fillDefaults();
            foreach ($entity->photos->getValues() as $i => $photo) {
                $photo->position = $i;
            }
        }
    }

    public static function getEntityFqcn(): string
    {
        return Project::class;
    }
}
