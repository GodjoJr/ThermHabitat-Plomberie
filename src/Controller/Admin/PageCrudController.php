<?php

namespace App\Controller\Admin;

use App\Entity\Page;
use App\Entity\User;
use App\Enum\PageKey;
use App\Security\PageVoter;
use Doctrine\ORM\QueryBuilder;
use EasyCorp\Bundle\EasyAdminBundle\Attribute\AdminRoute;
use EasyCorp\Bundle\EasyAdminBundle\Collection\FieldCollection;
use EasyCorp\Bundle\EasyAdminBundle\Collection\FilterCollection;
use EasyCorp\Bundle\EasyAdminBundle\Config\Action;
use EasyCorp\Bundle\EasyAdminBundle\Config\Actions;
use EasyCorp\Bundle\EasyAdminBundle\Config\Crud;
use EasyCorp\Bundle\EasyAdminBundle\Dto\EntityDto;
use EasyCorp\Bundle\EasyAdminBundle\Dto\SearchDto;
use EasyCorp\Bundle\EasyAdminBundle\Field\ChoiceField;

/** @extends AbstractContentCrudController<Page> */
#[AdminRoute('/pages', name: 'pages')]
final class PageCrudController extends AbstractContentCrudController
{
    public function configureCrud(Crud $crud): Crud
    {
        return parent::configureCrud($crud)->setPageTitle(Crud::PAGE_INDEX, 'Autres pages')->setEntityPermission(PageVoter::EDIT);
    }

    public function configureActions(Actions $actions): Actions
    {
        return parent::configureActions($actions)->disable(Action::NEW, Action::DELETE);
    }

    public function createIndexQueryBuilder(SearchDto $searchDto, EntityDto $entityDto, FieldCollection $fields, FilterCollection $filters): QueryBuilder
    {
        $qb = parent::createIndexQueryBuilder($searchDto, $entityDto, $fields, $filters);
        if (!$this->isGranted(User::ROLE_ADMIN)) {
            $qb->andWhere('entity.key NOT IN (:legal)')->setParameter('legal', [PageKey::Legal, PageKey::Privacy]);
        }

        return $qb;
    }

    public function configureFields(string $pageName): iterable
    {
        yield ChoiceField::new('key', 'Page')->setFormTypeOption('choice_label', static fn (PageKey $k) => $k->label())->onlyOnIndex();
        yield $this->text('title', 'Titre');
        yield $this->richText('intro', 'Introduction')->setRequired(false);
        yield $this->richText('body', 'Texte')->setRequired(false)->setHelp('Les mentions légales et la confidentialité affichent aussi, automatiquement, les informations des réglages.');
        yield $this->image('image', 'Image');
        yield from $this->seoFields();
    }

    public static function getEntityFqcn(): string
    {
        return Page::class;
    }
}
