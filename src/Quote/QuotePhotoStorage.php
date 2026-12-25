<?php

namespace App\Quote;

use App\Entity\QuoteRequest;
use App\Entity\QuoteRequestPhoto;
use App\Media\ImageProcessor;
use App\Media\InvalidImage;
use Symfony\Component\DependencyInjection\Attribute\Autowire;
use Symfony\Component\Filesystem\Filesystem;
use Symfony\Component\HttpFoundation\File\File;

/** Garde les photos des clients hors du dossier public. */
final readonly class QuotePhotoStorage
{
    private const WIDTH = 1600;

    public function __construct(
        private ImageProcessor $processor,
        private Filesystem $files,
        #[Autowire('%app.storage_dir%/devis')] private string $dir,
    ) {
    }

    /** @throws InvalidImage */
    public function store(QuoteRequest $request, File $file): QuoteRequestPhoto
    {
        $token = bin2hex(random_bytes(16));
        try {
            $image = $this->processor->process($file->getPathname(), "$this->dir/$token", [self::WIDTH]);
        } catch (InvalidImage $e) {
            $this->files->remove("$this->dir/$token");
            throw $e;
        }
        $width = $image->widths[0];
        $this->files->remove("$this->dir/$token/$width.webp");
        $photo = new QuoteRequestPhoto($request, $token, $width);
        $request->photos->add($photo);

        return $photo;
    }

    public function path(QuoteRequestPhoto $photo): string
    {
        return "$this->dir/$photo->token/$photo->width.jpg";
    }

    public function delete(QuoteRequest $request): void
    {
        foreach ($request->photos as $photo) {
            $this->files->remove("$this->dir/$photo->token");
        }
    }
}
