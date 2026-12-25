<?php

namespace App\Media;

use App\Entity\Media;
use App\Entity\ProjectPhoto;
use App\Entity\TradeSection;
use Doctrine\ORM\EntityManagerInterface;

/** Retrouve les contenus qui utilisent une image, en lisant le mapping Doctrine. */
final readonly class MediaUsage
{
    public function __construct(private EntityManagerInterface $em)
    {
    }

    /** @return list<string> */
    public function find(Media $media): array
    {
        $labels = [];
        foreach ($this->em->getMetadataFactory()->getAllMetadata() as $meta) {
            foreach ($meta->getAssociationMappings() as $name => $mapping) {
                if (Media::class !== $mapping->targetEntity || !$mapping->isToOneOwningSide()) {
                    continue;
                }
                foreach ($this->em->getRepository($meta->getName())->findBy([$name => $media]) as $content) {
                    $labels[] = match (true) {
                        $content instanceof TradeSection => $content->trade.', '.$content,
                        $content instanceof ProjectPhoto => 'Chantier : '.$content->project,
                        $content instanceof \Stringable => (string) $content,
                        default => $meta->getReflectionClass()->getShortName(),
                    };
                }
            }
        }

        return array_values(array_unique($labels));
    }
}
