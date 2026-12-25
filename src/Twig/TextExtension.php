<?php

namespace App\Twig;

use Twig\Attribute\AsTwigFilter;

final class TextExtension
{
    /** Garde les noms composés (Clermont-Ferrand, Puy-de-Dôme) sur une seule ligne, sans changer le texte lu par Google. */
    #[AsTwigFilter('names', isSafe: ['html'])]
    public function names(?string $text): string
    {
        return (string) preg_replace('/\p{Lu}\p{L}+(?:-[\p{L}’]+)+/u', '<span class="nb">$0</span>', htmlspecialchars((string) $text));
    }
}
