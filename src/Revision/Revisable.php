<?php

namespace App\Revision;

/** Contenu dont les versions précédentes sont conservées. */
interface Revisable extends \Stringable
{
    public ?int $id { get; }
}
