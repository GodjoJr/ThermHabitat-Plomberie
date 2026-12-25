<?php

namespace App\Controller\Admin;

use App\Entity\City;
use App\Entity\User;
use EasyCorp\Bundle\EasyAdminBundle\Attribute\AdminRoute;
use EasyCorp\Bundle\EasyAdminBundle\Config\Crud;
use EasyCorp\Bundle\EasyAdminBundle\Field\BooleanField;
use EasyCorp\Bundle\EasyAdminBundle\Field\IntegerField;

/** @extends AbstractContentCrudController<City> */
#[AdminRoute('/villes', name: 'cities')]
final class CityCrudController extends AbstractContentCrudController
{
    public function configureCrud(Crud $crud): Crud
    {
        return parent::configureCrud($crud)->setPageTitle(Crud::PAGE_INDEX, 'Villes')->setDefaultSort(['position' => 'ASC']);
    }

    public function configureFields(string $pageName): iterable
    {
        yield $this->text('name', 'Ville');
        yield BooleanField::new('published', 'En ligne')->renderAsSwitch(false)->setHelp('Il faut au moins 200 mots propres à la ville.');
        yield $this->text('title', 'Titre de la page')->hideOnIndex();
        yield $this->richText('intro', 'Introduction');
        yield $this->richText('body', 'Texte');
        yield $this->image('image', 'Image');
        yield $this->text('source', 'Source des chiffres')->setRequired(false)->hideOnIndex();
        yield IntegerField::new('position', 'Ordre')->setColumns(3)->setPermission(User::ROLE_ADMIN);
        yield from $this->seoFields(true);
    }

    public static function getEntityFqcn(): string
    {
        return City::class;
    }
}
