<?php

namespace App\Controller\Admin;

use App\Entity\User;
use Doctrine\ORM\EntityManagerInterface;
use EasyCorp\Bundle\EasyAdminBundle\Attribute\AdminRoute;
use EasyCorp\Bundle\EasyAdminBundle\Config\Action;
use EasyCorp\Bundle\EasyAdminBundle\Config\Actions;
use EasyCorp\Bundle\EasyAdminBundle\Config\Crud;
use EasyCorp\Bundle\EasyAdminBundle\Context\AdminContext;
use EasyCorp\Bundle\EasyAdminBundle\Controller\AbstractCrudController;
use EasyCorp\Bundle\EasyAdminBundle\Field\ChoiceField;
use EasyCorp\Bundle\EasyAdminBundle\Field\EmailField;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\PasswordHasher\Hasher\UserPasswordHasherInterface;

/** @extends AbstractCrudController<User> */
#[AdminRoute('/utilisateurs', name: 'users')]
final class UserCrudController extends AbstractCrudController
{
    public function __construct(private readonly UserPasswordHasherInterface $hasher)
    {
    }

    public static function getEntityFqcn(): string
    {
        return User::class;
    }

    public function configureCrud(Crud $crud): Crud
    {
        return $crud->setEntityPermission(User::ROLE_ADMIN)->showEntityActionsInlined()
            ->setPageTitle(Crud::PAGE_INDEX, 'Comptes')->setPageTitle(Crud::PAGE_NEW, 'Ajouter un compte')
            ->setHelp(Crud::PAGE_NEW, 'La personne choisira son mot de passe avec le lien « Mot de passe oublié ».');
    }

    public function configureActions(Actions $actions): Actions
    {
        $admin = array_fill_keys([Action::INDEX, Action::NEW, Action::EDIT, Action::DELETE, 'resetTwoFactor'], User::ROLE_ADMIN);

        return $actions->disable(Action::BATCH_DELETE, Action::DETAIL)
            ->add(Crud::PAGE_INDEX, Action::new('resetTwoFactor', 'Débloquer la connexion')->linkToCrudAction('resetTwoFactor')->renderAsForm())
            ->setPermissions($admin);
    }

    public function configureFields(string $pageName): iterable
    {
        yield EmailField::new('email', 'Adresse e-mail')->setColumns(12);
        yield ChoiceField::new('role', 'Accès')->setChoices(['Simplifié (artisan)' => User::ROLE_ARTISAN, 'Complet (administrateur)' => User::ROLE_ADMIN])->setColumns(12);
    }

    public function persistEntity(EntityManagerInterface $entityManager, object $entityInstance): void
    {
        // Mot de passe inutilisable jusqu'à ce que la personne choisisse le sien.
        $entityInstance->setPassword($this->hasher->hashPassword($entityInstance, bin2hex(random_bytes(32))));
        parent::persistEntity($entityManager, $entityInstance);
    }

    public function deleteEntity(EntityManagerInterface $entityManager, object $entityInstance): void
    {
        if ($entityInstance === $this->getUser()) {
            $this->addFlash('danger', 'Vous ne pouvez pas supprimer votre propre compte.');

            return;
        }
        parent::deleteEntity($entityManager, $entityInstance);
    }

    /** @param AdminContext<User> $context */
    #[AdminRoute('/{entityId}/debloquer', name: 'reset_two_factor', options: ['methods' => ['POST']])]
    public function resetTwoFactor(AdminContext $context, EntityManagerInterface $em): Response
    {
        $this->denyAccessUnlessGranted(User::ROLE_ADMIN);
        $user = $context->getEntity()->getInstance();
        if ($user instanceof User) {
            $user->resetTwoFactor();
            $em->flush();
            $this->addFlash('success', \sprintf('La connexion de %s est débloquée. Ses appareils de confiance sont oubliés.', $user->getEmail()));
        }

        return $this->redirectToRoute('admin_users_index');
    }
}
