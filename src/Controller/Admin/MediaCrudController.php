<?php

namespace App\Controller\Admin;

use App\Entity\Media;
use App\Entity\User;
use App\Enum\MediaOrigin;
use App\Media\MediaStorage;
use App\Media\MediaUsage;
use Doctrine\ORM\EntityManagerInterface;
use EasyCorp\Bundle\EasyAdminBundle\Attribute\AdminRoute;
use EasyCorp\Bundle\EasyAdminBundle\Config\Action;
use EasyCorp\Bundle\EasyAdminBundle\Config\Actions;
use EasyCorp\Bundle\EasyAdminBundle\Config\Crud;
use EasyCorp\Bundle\EasyAdminBundle\Context\AdminContext;
use EasyCorp\Bundle\EasyAdminBundle\Config\KeyValueStore;
use EasyCorp\Bundle\EasyAdminBundle\Field\ChoiceField;
use EasyCorp\Bundle\EasyAdminBundle\Field\Field;
use EasyCorp\Bundle\EasyAdminBundle\Field\FormField;
use EasyCorp\Bundle\EasyAdminBundle\Field\IntegerField;
use EasyCorp\Bundle\EasyAdminBundle\Field\UrlField;
use Symfony\Component\HttpFoundation\Response;

/** @extends AbstractContentCrudController<Media> */
#[AdminRoute('/images', name: 'medias')]
final class MediaCrudController extends AbstractContentCrudController
{
    public function __construct(private readonly MediaUsage $usage, private readonly MediaStorage $storage)
    {
    }

    public static function getEntityFqcn(): string
    {
        return Media::class;
    }

    public function configureCrud(Crud $crud): Crud
    {
        return parent::configureCrud($crud)->setPageTitle(Crud::PAGE_INDEX, 'Images')->setDefaultSort(['id' => 'DESC'])->setSearchFields(['alt', 'author'])
            ->overrideTemplate('crud/index', 'admin/media/index.html.twig');
    }

    public function configureActions(Actions $actions): Actions
    {
        // L'ajout passe par la même fenêtre que dans les formulaires.
        return parent::configureActions($actions)->disable(Action::NEW);
    }

    public function configureFields(string $pageName): iterable
    {
        yield Field::new('thumbnail', 'Image')->setTemplatePath('admin/media/thumbnail.html.twig')->onlyOnIndex()->setSortable(false);
        yield $this->text('alt', 'Description de l’image')->setHelp('Ce que l’on voit, en une phrase. Elle est lue aux personnes aveugles et par Google.');
        yield ChoiceField::new('origin', 'Origine')->setFormTypeOption('choice_label', static fn (MediaOrigin $o) => $o->label())->setColumns(12);
        yield FormField::addFieldset('Partie importante de l’image')->setHelp('Touchez l’endroit à garder visible quand l’image est recadrée.');
        yield Field::new('token', false)->setFormTypeOption('mapped', false)->setFormTypeOption('block_prefix', 'focal_point')->onlyOnForms()->setRequired(false)->setColumns(12);
        yield IntegerField::new('focalX', 'Position de gauche à droite (%)')->onlyOnForms()->setFormTypeOption('attr', ['min' => 0, 'max' => 100, 'data-focal' => 'x'])->setColumns(6);
        yield IntegerField::new('focalY', 'Position de haut en bas (%)')->onlyOnForms()->setFormTypeOption('attr', ['min' => 0, 'max' => 100, 'data-focal' => 'y'])->setColumns(6);
        yield FormField::addFieldset('Licence')->setHelp('À remplir seulement pour une image libre de droits.');
        yield $this->text('author', 'Auteur')->setRequired(false);
        yield $this->text('license', 'Licence')->setRequired(false)->hideOnIndex();
        yield UrlField::new('licenseUrl', 'Adresse de la licence')->setColumns(12)->hideOnIndex();
        yield UrlField::new('sourceUrl', 'Adresse d’origine')->setColumns(12)->hideOnIndex();
    }

    public function delete(AdminContext $context): KeyValueStore|Response
    {
        $media = $context->getEntity()->getInstance();
        if ($media instanceof Media && [] !== $uses = $this->usage->find($media)) {
            $this->addFlash('danger', 'Cette image est utilisée ici : '.implode(' ; ', $uses).'. Remplacez-la avant de la supprimer.');

            return $this->redirectToRoute('admin_medias_index');
        }

        return parent::delete($context);
    }

    public function deleteEntity(EntityManagerInterface $entityManager, object $entityInstance): void
    {
        parent::deleteEntity($entityManager, $entityInstance);
        if ($entityInstance instanceof Media) {
            $this->storage->deleteFiles($entityInstance);
        }
    }
}
