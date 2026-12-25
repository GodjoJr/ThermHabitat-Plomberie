<?php

namespace App\Media;

use App\Entity\Media;
use App\Enum\MediaOrigin;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Component\DependencyInjection\Attribute\Autowire;
use Symfony\Component\Filesystem\Filesystem;
use Symfony\Component\HttpFoundation\File\File;

/** Range l'original hors du site public et publie seulement les variantes nettoyées. */
final readonly class MediaStorage
{
    public function __construct(
        private ImageProcessor $processor,
        private EntityManagerInterface $em,
        private Filesystem $files,
        #[Autowire('%app.medias_dir%')] private string $publicDir,
        #[Autowire('%app.storage_dir%/originals')] private string $originalsDir,
    ) {
    }

    /** @throws InvalidImage */
    public function store(File $file, string $alt, MediaOrigin $origin = MediaOrigin::Own): Media
    {
        $media = new Media();
        $media->token = bin2hex(random_bytes(12));
        $media->alt = trim($alt);
        $media->origin = $origin;
        $dir = "$this->publicDir/$media->token";
        try {
            $image = $this->processor->process($file->getPathname(), $dir);
        } catch (InvalidImage $e) {
            $this->files->remove($dir);
            throw $e;
        }
        [$media->width, $media->height, $media->widths] = [$image->width, $image->height, $image->widths];
        $this->files->copy($file->getPathname(), "$this->originalsDir/$media->token");
        $this->em->persist($media);

        return $media;
    }

    public function deleteFiles(Media $media): void
    {
        if ('' !== $media->token) {
            $this->files->remove(["$this->publicDir/$media->token", "$this->originalsDir/$media->token"]);
        }
    }
}
