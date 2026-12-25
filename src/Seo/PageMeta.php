<?php

namespace App\Seo;

use App\Entity\Media;

final readonly class PageMeta
{
    public function __construct(public string $title, public string $description, public string $canonical, public ?Media $image = null)
    {
    }
}
