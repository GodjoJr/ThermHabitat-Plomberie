<?php

namespace App\Revision;

use App\Entity\ContentRevision;
use App\Entity\User;
use Doctrine\Common\Collections\Collection;
use Doctrine\DBAL\Types\Type;
use Doctrine\ORM\EntityManagerInterface;
use Doctrine\ORM\Mapping\ClassMetadata;
use Doctrine\ORM\Mapping\OneToManyAssociationMapping;
use Psr\Clock\ClockInterface;

/**
 * Conserve l'état de chaque contenu après enregistrement et sait y revenir.
 *
 * Les champs, les liens et les éléments possédés (sections, questions, photos) sont lus dans le mapping Doctrine :
 * un champ ajouté à une entité est donc conservé sans rien changer ici.
 */
final readonly class RevisionRecorder
{
    /** L'état courant et les 10 précédents. */
    public const KEPT = 11;

    public function __construct(private EntityManagerInterface $em, private ClockInterface $clock)
    {
    }

    public function record(Revisable $content, ?User $by = null): void
    {
        $class = $this->shortName($content);
        $data = $this->export($content);
        $revisions = $this->history($content);
        if ([] !== $revisions && $revisions[0]->data == $data) {
            return;
        }
        $this->em->persist(new ContentRevision($class, (int) $content->id, mb_substr((string) $content, 0, 200), $data, $this->clock->now(), $by?->getEmail()));
        foreach (\array_slice($revisions, self::KEPT - 1) as $old) {
            $this->em->remove($old);
        }
        $this->em->flush();
    }

    /** @return list<ContentRevision> de la plus récente à la plus ancienne */
    public function history(Revisable $content): array
    {
        return $this->em->getRepository(ContentRevision::class)->findBy(['contentClass' => $this->shortName($content), 'contentId' => $content->id], ['id' => 'DESC']);
    }

    public function content(ContentRevision $revision): ?Revisable
    {
        /** @var class-string<Revisable> $class */
        $class = 'App\\Entity\\'.$revision->contentClass;

        return $this->em->find($class, $revision->contentId);
    }

    /** @param list<string> $locked champs que cette personne n'a pas le droit de changer */
    public function restore(ContentRevision $revision, User $by, array $locked = []): void
    {
        $content = $this->content($revision) ?? throw new \RuntimeException('Ce contenu a été supprimé.');
        $this->import($content, array_diff_key($revision->data, array_flip($locked)));
        $this->em->flush();
        $this->record($content, $by);
    }

    /** Applique une version sans rien enregistrer. */
    public function apply(Revisable $content, ContentRevision $revision): void
    {
        $this->import($content, $revision->data);
    }

    private function shortName(object $content): string
    {
        return $this->em->getClassMetadata($content::class)->getReflectionClass()->getShortName();
    }

    /** @return array<string, mixed> */
    private function export(object $entity, ?string $skip = null): array
    {
        $meta = $this->em->getClassMetadata($entity::class);
        $platform = $this->em->getConnection()->getDatabasePlatform();
        $data = [];
        foreach ($meta->getFieldNames() as $field) {
            if (!$meta->isIdentifier($field)) {
                $value = $meta->getFieldValue($entity, $field);
                $data[$field] = $value instanceof \BackedEnum ? $value->value : Type::getType((string) $meta->getTypeOfField($field))->convertToDatabaseValue($value, $platform);
            }
        }
        foreach ($meta->getAssociationMappings() as $name => $mapping) {
            if ($name === $skip) {
                continue;
            }
            $value = $meta->getFieldValue($entity, $name);
            if ($mapping->isToOneOwningSide()) {
                $data[$name] = $value?->id;
            } elseif ($mapping instanceof OneToManyAssociationMapping && $mapping->orphanRemoval) {
                /* @var Collection<int, object> $value */
                $data[$name] = array_map(fn (object $child) => $this->export($child, $mapping->mappedBy), array_values($value->toArray()));
            }
        }

        return $data;
    }

    /** @param array<string, mixed> $data */
    private function import(object $entity, array $data, ?string $skip = null): void
    {
        $meta = $this->em->getClassMetadata($entity::class);
        $platform = $this->em->getConnection()->getDatabasePlatform();
        foreach ($meta->getFieldNames() as $field) {
            if ($meta->isIdentifier($field) || !\array_key_exists($field, $data)) {
                continue;
            }
            $enum = $meta->getFieldMapping($field)->enumType;
            $value = null !== $enum ? (null === $data[$field] ? null : $enum::from($data[$field])) : Type::getType((string) $meta->getTypeOfField($field))->convertToPHPValue($data[$field], $platform);
            $meta->setFieldValue($entity, $field, $value);
        }
        foreach ($meta->getAssociationMappings() as $name => $mapping) {
            if ($name === $skip || !\array_key_exists($name, $data)) {
                continue;
            }
            if ($mapping->isToOneOwningSide()) {
                // Une image supprimée depuis revient vide, sans erreur.
                $target = null === $data[$name] ? null : $this->em->find($mapping->targetEntity, $data[$name]);
                if (null !== $target || $this->isNullable($meta, $name)) {
                    $meta->setFieldValue($entity, $name, $target);
                }
            } elseif ($mapping instanceof OneToManyAssociationMapping && $mapping->orphanRemoval) {
                /** @var Collection<int, object> $children */
                $children = $meta->getFieldValue($entity, $name);
                $children->clear();
                foreach ($data[$name] as $childData) {
                    $child = new ($mapping->targetEntity)();
                    $this->import($child, $childData, $mapping->mappedBy);
                    $this->em->getClassMetadata($mapping->targetEntity)->setFieldValue($child, $mapping->mappedBy, $entity);
                    $children->add($child);
                }
            }
        }
    }

    /** @param ClassMetadata<object> $meta */
    private function isNullable(ClassMetadata $meta, string $association): bool
    {
        $mapping = $meta->getAssociationMapping($association);

        return $mapping->isToOneOwningSide() && ($mapping->joinColumns[0]->nullable ?? true);
    }
}
