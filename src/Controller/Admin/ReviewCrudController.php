<?php

namespace App\Controller\Admin;

use App\Entity\Review;
use EasyCorp\Bundle\EasyAdminBundle\Attribute\AdminRoute;
use EasyCorp\Bundle\EasyAdminBundle\Config\Crud;
use EasyCorp\Bundle\EasyAdminBundle\Field\BooleanField;
use EasyCorp\Bundle\EasyAdminBundle\Field\DateField;
use EasyCorp\Bundle\EasyAdminBundle\Field\IntegerField;
use EasyCorp\Bundle\EasyAdminBundle\Field\UrlField;

/** @extends AbstractContentCrudController<Review> */
#[AdminRoute('/avis', name: 'reviews')]
final class ReviewCrudController extends AbstractContentCrudController
{
    protected const ADMIN_CREATES = false;

    public function configureCrud(Crud $crud): Crud
    {
        return parent::configureCrud($crud)->setPageTitle(Crud::PAGE_INDEX, 'Avis de clients')->setDefaultSort(['givenOn' => 'DESC'])->setPageTitle(Crud::PAGE_NEW, 'Ajouter un avis');
    }

    public function configureFields(string $pageName): iterable
    {
        yield $this->text('author', 'Prénom du client')->setHelp('N’ajoutez que de vrais avis, avec l’accord du client.');
        yield $this->longText('body', 'Avis');
        yield IntegerField::new('rating', 'Note sur 5')->setColumns(4);
        yield DateField::new('givenOn', 'Date de l’avis')->setColumns(4);
        yield $this->text('source', 'Origine')->setHelp('Google, par exemple.')->setColumns(4);
        yield UrlField::new('url', 'Lien vers l’avis')->setColumns(12)->setRequired(false)->hideOnIndex();
        yield BooleanField::new('published', 'En ligne')->renderAsSwitch(false);
    }

    public static function getEntityFqcn(): string
    {
        return Review::class;
    }
}
