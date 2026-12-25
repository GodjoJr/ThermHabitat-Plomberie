<?php

namespace App\Controller\Admin;

use App\Entity\Project;
use App\Entity\Trade;
use App\Entity\User;
use App\Enum\Room;
use EasyCorp\Bundle\EasyAdminBundle\Attribute\AdminRoute;
use Doctrine\ORM\EntityManagerInterface;
use EasyCorp\Bundle\EasyAdminBundle\Config\Crud;
use EasyCorp\Bundle\EasyAdminBundle\Config\KeyValueStore;
use EasyCorp\Bundle\EasyAdminBundle\Context\AdminContext;
use EasyCorp\Bundle\EasyAdminBundle\Field\BooleanField;
use EasyCorp\Bundle\EasyAdminBundle\Field\ChoiceField;
use EasyCorp\Bundle\EasyAdminBundle\Field\CollectionField;
use EasyCorp\Bundle\EasyAdminBundle\Field\FormField;
use EasyCorp\Bundle\EasyAdminBundle\Field\IntegerField;
use Symfony\Component\HttpFoundation\Response;

/** @extends AbstractContentCrudController<Trade> */
#[AdminRoute('/metiers', name: 'trades')]
final class TradeCrudController extends AbstractContentCrudController
{
    public function configureCrud(Crud $crud): Crud
    {
        return parent::configureCrud($crud)->setPageTitle(Crud::PAGE_INDEX, 'Métiers')->setDefaultSort(['position' => 'ASC']);
    }

    public function configureFields(string $pageName): iterable
    {
        yield $this->text('name', 'Métier');
        yield BooleanField::new('published', 'En ligne')->renderAsSwitch(false);
        yield $this->text('title', 'Titre de la page')->hideOnIndex();
        yield $this->text('summary', 'Résumé pour l’accueil')->hideOnIndex();
        yield $this->richText('intro', 'Introduction');
        yield $this->image('image', 'Image');
        yield $this->text('buttonLabel', 'Texte du bouton')->hideOnIndex();
        yield FormField::addFieldset('Contenu de la page');
        yield CollectionField::new('sections', 'Parties')->useEntryCrudForm(TradeSectionCrudController::class)->setEntryIsComplex()->setColumns(12)->hideOnIndex();
        yield CollectionField::new('faqs', 'Questions fréquentes')->useEntryCrudForm(TradeFaqCrudController::class)->setEntryIsComplex()->setColumns(12)->hideOnIndex();
        yield FormField::addFieldset('Place dans le site')->setPermission(User::ROLE_ADMIN);
        yield ChoiceField::new('room', 'Pièce de la maison')->setFormTypeOption('choice_label', static fn (Room $r) => $r->label())->setRequired(false)->setColumns(6)->hideOnIndex()->setPermission(User::ROLE_ADMIN);
        yield IntegerField::new('position', 'Ordre')->setColumns(6)->setPermission(User::ROLE_ADMIN);
        yield BooleanField::new('emergency', 'Afficher les tarifs de dépannage')->hideOnIndex()->setPermission(User::ROLE_ADMIN);
        yield from $this->seoFields(true);
    }

    public function delete(AdminContext $context): KeyValueStore|Response
    {
        $trade = $context->getEntity()->getInstance();
        /** @var EntityManagerInterface $em */
        $em = $this->container->get('doctrine')->getManager();
        $projects = $em->getRepository(Project::class)->findBy(['trade' => $trade]);
        if ([] !== $projects) {
            $this->addFlash('danger', 'Ce métier est utilisé par ces chantiers : '.implode(' ; ', array_map(strval(...), $projects)).'. Changez leur métier avant de le supprimer.');

            return $this->redirectToRoute('admin_trades_index');
        }

        return parent::delete($context);
    }

    public static function getEntityFqcn(): string
    {
        return Trade::class;
    }
}
