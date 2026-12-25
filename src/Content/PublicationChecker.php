<?php

namespace App\Content;

use App\Entity\City;
use App\Entity\HomeContent;
use App\Entity\Page;
use App\Entity\Presentation;
use App\Entity\Project;
use App\Entity\Trade;

/** Dit, en français, ce qui empêche de publier un contenu. */
final class PublicationChecker
{
    public const MARKER = '[À CONFIRMER]';
    public const CITY_WORDS = 200;

    /** @return list<string> vide si le contenu peut être publié */
    public function problems(Trade|City|Project|Page|HomeContent|Presentation $content): array
    {
        $problems = [];
        $children = match (true) {
            $content instanceof Trade => [...$content->sections, ...$content->faqs],
            $content instanceof Project => $content->photos->toArray(),
            default => [],
        };
        foreach ([$content, ...$children] as $part) {
            foreach (get_object_vars($part) as $value) {
                $value = \is_array($value) ? json_encode($value, \JSON_UNESCAPED_UNICODE) : $value;
                if (\is_string($value) && str_contains($value, self::MARKER)) {
                    $problems[] = 'Un passage est encore marqué « '.self::MARKER.' ».';
                    break 2;
                }
            }
        }
        if ($content instanceof City && self::CITY_WORDS > $words = $this->countWords($content->intro.' '.$content->body)) {
            $problems[] = \sprintf('Le texte compte %d mots. Il en faut au moins %d pour être utile et bien référencé.', $words, self::CITY_WORDS);
        }
        if ($content instanceof Project && $content->photos->isEmpty()) {
            $problems[] = 'Ajoutez au moins une photo du chantier.';
        }

        if ($content instanceof Presentation && ('' === trim((string) $content->firstName) || '' === trim((string) $content->summary))) {
            $problems[] = 'Indiquez votre prénom et quelques phrases avant de mettre votre présentation en ligne.';
        }

        return $problems;
    }

    public function countWords(string $html): int
    {
        $text = html_entity_decode(strip_tags(str_replace('<', ' <', $html)));

        return (int) preg_match_all('/[\p{L}\p{N}][\p{L}\p{N}’\'-]*/u', $text);
    }
}
