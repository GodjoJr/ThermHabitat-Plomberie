<?php

namespace App\Twig;

use App\Entity\Media;
use Twig\Attribute\AsTwigFunction;

final class MediaExtension
{
    #[AsTwigFunction('media', isSafe: ['html'])]
    public function media(?Media $media, string $sizes = '100vw', bool $priority = false, ?string $alt = null): string
    {
        if (null === $media || [] === $media->widths) {
            return '';
        }
        $srcset = static fn (string $format) => implode(', ', array_map(static fn (int $w) => $media->path($w, $format)." {$w}w", $media->widths));
        $default = $media->widths[(int) floor((\count($media->widths) - 1) / 2)];

        return \sprintf(
            '<picture><source type="image/webp" srcset="%s" sizes="%s"><img src="%s" srcset="%s" sizes="%2$s" width="%d" height="%d" alt="%s" class="%s"%s decoding="async"></picture>',
            $srcset('webp'),
            htmlspecialchars($sizes),
            $media->path($default, 'jpg'),
            $srcset('jpg'),
            $media->width,
            $media->height,
            htmlspecialchars($alt ?? (string) $media->alt),
            $media->focusClass(),
            $priority ? ' fetchpriority="high"' : ' loading="lazy"',
        );
    }
}
