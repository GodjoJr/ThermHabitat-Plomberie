<?php

namespace App\Twig;

use Twig\Attribute\AsTwigFilter;

final class TextExtension
{
    /** Première phrase d'un texte mis en forme. */
    #[AsTwigFilter('first_sentence')]
    public function firstSentence(?string $html): string
    {
        $text = trim((string) preg_replace('/[ \n\t]+/', ' ', html_entity_decode(strip_tags(str_replace('<', ' <', (string) $html)))));
        $text = (string) preg_replace('/ ([.,])/u', '$1', $text);

        return preg_match('/^.+?[.!?](?= |$)/u', $text, $match) ? $match[0] : $text;
    }

    /** Garde les noms composés (Clermont-Ferrand, Puy-de-Dôme) sur une seule ligne, sans changer le texte lu par Google. */
    #[AsTwigFilter('names', isSafe: ['html'])]
    public function names(?string $text): string
    {
        return (string) preg_replace('/\p{Lu}\p{L}+(?:-[\p{L}’]+)+|chauffe-eau/u', '<span class="nb">$0</span>', htmlspecialchars((string) $text));
    }
}
