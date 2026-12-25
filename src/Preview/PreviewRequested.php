<?php

namespace App\Preview;

/** Interrompt l'enregistrement d'un formulaire : il faut seulement montrer le résultat. */
final class PreviewRequested extends \RuntimeException
{
    public function __construct(public readonly object $content)
    {
        parent::__construct('Aperçu demandé.');
    }
}
