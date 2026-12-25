<?php

namespace App\Controller\Admin;

use App\Entity\QuoteRequest;
use App\Entity\User;
use App\Enum\EmailState;
use App\Enum\QuoteStatus;
use App\Quote\QuotePhotoStorage;
use Doctrine\ORM\EntityManagerInterface;
use EasyCorp\Bundle\EasyAdminBundle\Attribute\AdminRoute;
use EasyCorp\Bundle\EasyAdminBundle\Config\Action;
use EasyCorp\Bundle\EasyAdminBundle\Config\Actions;
use EasyCorp\Bundle\EasyAdminBundle\Config\Crud;
use EasyCorp\Bundle\EasyAdminBundle\Context\AdminContext;
use EasyCorp\Bundle\EasyAdminBundle\Controller\AbstractCrudController;
use EasyCorp\Bundle\EasyAdminBundle\Field\ChoiceField;
use EasyCorp\Bundle\EasyAdminBundle\Field\DateTimeField;
use EasyCorp\Bundle\EasyAdminBundle\Field\TextField;
use Symfony\Component\HttpFoundation\Response;

/** @extends AbstractCrudController<QuoteRequest> */
#[AdminRoute('/demandes', name: 'quotes')]
final class QuoteRequestCrudController extends AbstractCrudController
{
    public function __construct(private readonly QuotePhotoStorage $photos)
    {
    }

    public static function getEntityFqcn(): string
    {
        return QuoteRequest::class;
    }

    public function configureCrud(Crud $crud): Crud
    {
        return $crud->setPageTitle(Crud::PAGE_INDEX, 'Demandes de devis')->setPageTitle(Crud::PAGE_DETAIL, static fn (QuoteRequest $q) => (string) $q)
            ->setDefaultSort(['createdAt' => 'DESC'])->showEntityActionsInlined()->setSearchFields(['name', 'phone', 'town', 'message'])
            ->overrideTemplate('crud/detail', 'admin/quote_detail.html.twig');
    }

    public function configureActions(Actions $actions): Actions
    {
        return $actions->disable(Action::NEW, Action::EDIT, Action::BATCH_DELETE)
            ->add(Crud::PAGE_INDEX, Action::DETAIL)
            ->update(Crud::PAGE_INDEX, Action::DETAIL, static fn (Action $a) => $a->setLabel('Voir'))
            ->setPermission(Action::DELETE, User::ROLE_ADMIN);
    }

    public function configureFields(string $pageName): iterable
    {
        yield DateTimeField::new('createdAt', 'Reçue le')->setFormat('d MMMM, HH:mm');
        yield TextField::new('name', 'Client');
        yield TextField::new('town', 'Commune');
        yield TextField::new('interventionLabel', 'Demande');
        yield ChoiceField::new('status', 'Suivi')->setChoices(QuoteStatus::cases())->renderAsBadges([
            QuoteStatus::New->value => 'danger', QuoteStatus::CalledBack->value => 'warning', QuoteStatus::QuoteSent->value => 'info', QuoteStatus::Closed->value => 'success',
        ]);
        yield ChoiceField::new('emailState', 'E-mail')->setChoices(EmailState::cases());
    }

    /** @param AdminContext<QuoteRequest> $context */
    #[AdminRoute('/{entityId}/suivi', name: 'status', options: ['methods' => ['POST']])]
    public function status(AdminContext $context, EntityManagerInterface $em): Response
    {
        $quote = $context->getEntity()->getInstance();
        $status = QuoteStatus::tryFrom($context->getRequest()->request->getString('status'));
        if (null === $quote || null === $status || !$this->isCsrfTokenValid('quote_status', $context->getRequest()->request->getString('_token'))) {
            throw $this->createAccessDeniedException();
        }
        $quote->status = $status;
        $quote->lastContactAt = \Symfony\Component\Clock\now();
        $em->flush();
        $this->addFlash('success', \sprintf('Suivi enregistré : %s.', $status->label()));

        return $this->redirectToRoute('admin_quotes_detail', ['entityId' => $quote->id]);
    }

    public function deleteEntity(EntityManagerInterface $entityManager, object $entityInstance): void
    {
        $this->photos->delete($entityInstance);
        parent::deleteEntity($entityManager, $entityInstance);
    }
}
