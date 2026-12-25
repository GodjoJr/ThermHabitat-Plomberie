<?php

namespace App\Controller\Admin;

use App\Content\SlugMaker;
use App\Entity\BusinessInfo;
use App\Entity\City;
use App\Entity\EmergencyRate;
use App\Entity\Intervention;
use App\Entity\Presentation;
use App\Entity\Project;
use App\Entity\ProjectPhoto;
use App\Entity\Trade;
use App\Entity\User;
use App\Enum\MediaOrigin;
use App\Media\MediaField;
use App\Preview\PreviewRenderer;
use App\Preview\PreviewRequested;
use App\Revision\Revisable;
use App\Revision\RevisionRecorder;
use Doctrine\ORM\EntityManagerInterface;
use EasyCorp\Bundle\EasyAdminBundle\Config\Action;
use EasyCorp\Bundle\EasyAdminBundle\Config\Actions;
use EasyCorp\Bundle\EasyAdminBundle\Config\Crud;
use EasyCorp\Bundle\EasyAdminBundle\Context\AdminContext;
use EasyCorp\Bundle\EasyAdminBundle\Config\KeyValueStore;
use EasyCorp\Bundle\EasyAdminBundle\Contracts\Field\FieldInterface;
use EasyCorp\Bundle\EasyAdminBundle\Controller\AbstractCrudController;
use EasyCorp\Bundle\EasyAdminBundle\Field\FormField;
use EasyCorp\Bundle\EasyAdminBundle\Field\TextareaField;
use EasyCorp\Bundle\EasyAdminBundle\Field\TextEditorField;
use EasyCorp\Bundle\EasyAdminBundle\Field\TextField;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Validator\Constraints\Length;
use Symfony\Contracts\Service\Attribute\Required;

/**
 * Base des écrans de contenu : vocabulaire simple, versions précédentes, droits.
 *
 * @template T of object
 *
 * @extends AbstractCrudController<T>
 */
abstract class AbstractContentCrudController extends AbstractCrudController
{
    /** Contenu unique : l'écran s'ouvre directement sur la modification. */
    protected const SINGLE = false;
    /** Créer et supprimer est réservé à l'administrateur. */
    protected const ADMIN_CREATES = true;

    private RevisionRecorder $revisions;

    private SlugMaker $slugs;

    #[Required]
    public function setServices(RevisionRecorder $revisions, SlugMaker $slugs): void
    {
        $this->revisions = $revisions;
        $this->slugs = $slugs;
    }

    public function configureCrud(Crud $crud): Crud
    {
        return $crud
            ->showEntityActionsInlined()
            ->setPaginatorPageSize(50)
            ->setPageTitle(Crud::PAGE_EDIT, static fn (object $entity) => $entity instanceof \Stringable ? (string) $entity : 'Modifier')
            ->addFormTheme('admin/form_theme.html.twig');
    }

    public function configureActions(Actions $actions): Actions
    {
        $history = Action::new('versions', 'Versions précédentes', 'fa fa-clock-rotate-left')
            ->linkToRoute('admin_revisions', static fn (object $entity) => [
                'type' => (new \ReflectionClass(static::getEntityFqcn()))->getShortName(), 'id' => $entity instanceof Revisable ? $entity->id : 0,
            ]);

        $actions = $actions
            ->disable(Action::BATCH_DELETE, Action::DETAIL)
            ->setPermission(Action::DELETE, User::ROLE_ADMIN)
            ->update(Crud::PAGE_EDIT, Action::SAVE_AND_RETURN, static fn (Action $a) => $a->setLabel('Enregistrer'))
            ->remove(Crud::PAGE_EDIT, Action::SAVE_AND_CONTINUE);
        if (is_subclass_of(static::getEntityFqcn(), Revisable::class)) {
            $actions = $actions->add(Crud::PAGE_EDIT, $history);
        }
        if (PreviewRenderer::supports(static::getEntityFqcn())) {
            $name = (new \ReflectionClass(static::getEntityFqcn()))->getShortName();
            foreach (static::SINGLE ? [Crud::PAGE_EDIT] : [Crud::PAGE_EDIT, Crud::PAGE_NEW] as $page) {
                $actions = $actions->add($page, Action::new('preview', 'Aperçu', 'fa fa-eye')->linkToUrl('#')->renderAsButton()->setHtmlAttributes([
                    'form' => \sprintf('%s-%s-form', $page, $name), 'name' => 'preview', 'value' => '1', 'formtarget' => '_blank',
                ]));
            }
        }
        if (static::ADMIN_CREATES) {
            $actions = $actions->setPermission(Action::NEW, User::ROLE_ADMIN);
        }
        if (!static::SINGLE) {
            $actions = $actions
                ->update(Crud::PAGE_INDEX, Action::EDIT, static fn (Action $a) => $a->setLabel('Modifier'))
                ->remove(Crud::PAGE_NEW, Action::SAVE_AND_ADD_ANOTHER)
                ->update(Crud::PAGE_NEW, Action::SAVE_AND_RETURN, static fn (Action $a) => $a->setLabel('Enregistrer'));
        }

        return static::SINGLE ? $actions->disable(Action::NEW, Action::DELETE) : $actions;
    }

    public function index(AdminContext $context): KeyValueStore|Response
    {
        if (!static::SINGLE) {
            return parent::index($context);
        }
        /** @var EntityManagerInterface $em */
        $em = $this->container->get('doctrine')->getManager();
        $class = static::getEntityFqcn();
        $entity = $em->getRepository($class)->findOneBy([]);
        if (null === $entity) {
            $em->persist($entity = new $class());
            $em->flush();
        }

        return $this->redirectToRoute($context->getRequest()->attributes->getString('_route') ? str_replace('_index', '_edit', $context->getRequest()->attributes->getString('_route')) : 'admin', [
            'entityId' => $em->getClassMetadata($class)->getIdentifierValues($entity)['id'],
        ]);
    }

    public function persistEntity(EntityManagerInterface $entityManager, object $entityInstance): void
    {
        $this->interceptPreview($entityInstance);
        $this->beforeSave($entityInstance);
        $this->fillSlug($entityInstance);
        parent::persistEntity($entityManager, $entityInstance);
        $this->record($entityInstance);
    }

    public function updateEntity(EntityManagerInterface $entityManager, object $entityInstance): void
    {
        $this->interceptPreview($entityInstance);
        $this->beforeSave($entityInstance);
        $this->fillSlug($entityInstance);
        parent::updateEntity($entityManager, $entityInstance);
        $this->record($entityInstance);
    }

    /** Le formulaire est valide mais la personne veut seulement voir le résultat. */
    private function interceptPreview(object $entity): void
    {
        if ($this->container->get('request_stack')->getMainRequest()?->request->has('preview')) {
            throw new PreviewRequested($entity);
        }
    }

    protected function beforeSave(object $entity): void
    {
        if (property_exists($entity, 'isDemo') && $entity->isDemo) {
            $entity->isDemo = $this->isStillDemo($entity);
        }
    }

    /** Un exemple reste signalé tant que ce qui est fictif n'a pas été remplacé. */
    private function isStillDemo(object $entity): bool
    {
        if ($entity instanceof Project) {
            return $entity->photos->exists(static fn (int $i, ProjectPhoto $photo) => MediaOrigin::FreeLicense === $photo->media?->origin);
        }
        /** @var EntityManagerInterface $em */
        $em = $this->container->get('doctrine')->getManager();
        $before = $em->getUnitOfWork()->getOriginalEntityData($entity);
        $same = static fn (string $field): bool => ($before[$field] ?? null) == $entity->$field;

        return match (true) {
            $entity instanceof BusinessInfo => $entity->hasExamplePhone(),
            $entity instanceof Presentation => [] !== $entity->exampleFields(),
            $entity instanceof Intervention => $same('priceMin') && $same('priceMax') && $same('quoteOnly'),
            $entity instanceof EmergencyRate => $same('amount'),
            default => false,
        };
    }

    private function fillSlug(object $entity): void
    {
        if ($entity instanceof Trade || $entity instanceof City || $entity instanceof Project) {
            $this->slugs->fill($entity);
        }
    }

    private function record(object $entity): void
    {
        if ($entity instanceof Revisable) {
            /** @var User $user */
            $user = $this->getUser();
            $this->revisions->record($entity, $user);
        }
    }

    protected function richText(string $property, string $label): TextEditorField
    {
        return TextEditorField::new($property, $label)
            ->setTrixEditorConfig([
                'blockAttributes' => [
                    'default' => ['tagName' => 'p', 'breakOnReturn' => true],
                    'heading1' => ['tagName' => 'h2', 'terminal' => true, 'breakOnReturn' => true, 'group' => false],
                ],
            ])
            ->setFormTypeOption('sanitize_html', true)
            ->setFormTypeOption('sanitizer', 'site')
            ->setFormTypeOption('constraints', [new Length(max: 30000, maxMessage: 'Ce texte est trop long. Utilisez {{ limit }} caractères au maximum.')])
            ->setColumns(12)
            ->hideOnIndex();
    }

    protected function text(string $property, string $label): TextField
    {
        return TextField::new($property, $label)->setColumns(12);
    }

    protected function longText(string $property, string $label): TextareaField
    {
        return TextareaField::new($property, $label)->setColumns(12)->hideOnIndex();
    }

    protected function image(string $property, string $label): MediaField
    {
        return MediaField::new($property, $label)->setColumns(12)->hideOnIndex();
    }

    /** @return iterable<FieldInterface> */
    protected function seoFields(bool $slug = false): iterable
    {
        yield FormField::addFieldset('Référencement', 'fa fa-magnifying-glass')->renderCollapsed()->setPermission(User::ROLE_ADMIN);
        if ($slug) {
            yield $this->text('slug', 'Adresse de la page')->setRequired(false)->hideOnIndex()->setPermission(User::ROLE_ADMIN)
                ->setHelp('Laissez vide pour la créer automatiquement. Si vous la changez, l’ancienne adresse redirige vers la nouvelle.');
        }
        yield $this->text('seoTitle', 'Titre pour Google')->setRequired(false)->hideOnIndex()->setPermission(User::ROLE_ADMIN)->setHelp('60 caractères au maximum.');
        yield $this->longText('seoDescription', 'Description pour Google')->setRequired(false)->setPermission(User::ROLE_ADMIN)->setHelp('155 caractères au maximum.');
        yield $this->image('shareImage', 'Image de partage')->setPermission(User::ROLE_ADMIN);
    }
}
