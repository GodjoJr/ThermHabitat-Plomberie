<?php

namespace App\Media;

final readonly class ProcessedImage
{
    /** @param list<int> $widths largeurs produites, par ordre croissant */
    public function __construct(public int $width, public int $height, public array $widths)
    {
    }
}
