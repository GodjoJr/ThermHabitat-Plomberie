<?php

namespace App\Media;

use Imagine\Filter\Basic\Autorotate;
use Imagine\Exception\Exception as ImagineException;
use Imagine\Image\Box;
use Imagine\Image\ImagineInterface;
use Imagine\Image\Metadata\ExifMetadataReader;
use Imagine\Imagick\Imagine as ImagickImagine;
use Imagine\Gd\Imagine as GdImagine;

/** Vérifie une photo, la redresse, efface ses données EXIF et produit des variantes WebP et JPEG. */
final readonly class ImageProcessor
{
    private const MAX_PIXELS = 50_000_000;
    private const ACCEPTED = ['image/jpeg', 'image/png', 'image/webp'];
    private const HEIC = ['image/heic', 'image/heif', 'image/heic-sequence', 'image/heif-sequence'];

    private bool $useImagick;

    public function __construct(?bool $useImagick = null)
    {
        $this->useImagick = $useImagick ?? \extension_loaded('imagick');
    }

    /**
     * @param list<int> $widths
     *
     * @throws InvalidImage
     */
    public function process(string $source, string $targetDir, array $widths = [480, 800, 1200, 1600]): ProcessedImage
    {
        $this->check($source);

        try {
            $image = $this->imagine()->open($source);
            $image = (new Autorotate())->apply($image);
            $image->strip();
        } catch (\Throwable $e) {
            throw new InvalidImage('Cette photo ne peut pas être lue. Essayez avec une autre image.', previous: $e);
        }

        $size = $image->getSize();
        $targets = array_values(array_filter($widths, static fn (int $w) => $w < $size->getWidth()));
        if (\count($targets) < \count($widths)) {
            $targets[] = $size->getWidth();
        }

        if (!is_dir($targetDir) && !mkdir($targetDir, 0o755, true) && !is_dir($targetDir)) {
            throw new \RuntimeException('Dossier d’images impossible à créer.');
        }

        rsort($targets);
        foreach ($targets as $width) {
            $height = max(1, (int) round($size->getHeight() * $width / $size->getWidth()));
            // Chaque largeur part de la précédente, plus grande : bien plus rapide.
            try {
                $image = $image->resize(new Box($width, $height));
                $image->save("$targetDir/$width.webp", ['format' => 'webp', 'webp_quality' => 80]);
                $image->save("$targetDir/$width.jpg", ['format' => 'jpg', 'jpeg_quality' => 82, 'flatten' => true]);
            } catch (ImagineException $e) {
                throw new InvalidImage('Cette photo n’a pas pu être enregistrée. Réessayez avec une autre image.', previous: $e);
            }
        }

        return new ProcessedImage($size->getWidth(), $size->getHeight(), array_reverse($targets));
    }

    private function check(string $source): void
    {
        $mime = (new \finfo(\FILEINFO_MIME_TYPE))->file($source) ?: '';
        if (\in_array($mime, self::HEIC, true)) {
            if (!$this->useImagick || [] === \Imagick::queryFormats('HEIC')) {
                throw new InvalidImage('Ce format d’iPhone n’est pas accepté. Envoyez la photo en JPEG.');
            }
            $ping = new \Imagick();
            $ping->pingImage($source);
            [$width, $height] = [$ping->getImageWidth(), $ping->getImageHeight()];
        } else {
            $size = \in_array($mime, self::ACCEPTED, true) ? @getimagesize($source) : false;
            if (false === $size) {
                throw new InvalidImage('Ce fichier n’est pas une photo acceptée. Choisissez une image JPEG, PNG ou WebP.');
            }
            [$width, $height] = $size;
        }
        if ($width * $height > self::MAX_PIXELS) {
            throw new InvalidImage('Cette photo est trop grande. Choisissez une image de 50 mégapixels au maximum.');
        }
    }

    private function imagine(): ImagineInterface
    {
        $imagine = $this->useImagick ? new ImagickImagine() : new GdImagine();
        $imagine->setMetadataReader(new ExifMetadataReader());

        return $imagine;
    }
}
