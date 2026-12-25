<?php

namespace App\Seo;

use App\Content\SiteContent;
use App\Entity\City;
use App\Entity\HomeContent;
use App\Entity\Page;
use App\Entity\Presentation;
use App\Entity\Project;
use App\Entity\Trade;
use Symfony\Component\String\UnicodeString;
use Twig\Attribute\AsTwigFunction;

/** Titre, description et image de partage : ceux du back-office, ou une valeur calculée. */
final readonly class MetaBuilder
{
    private const BRAND = ' | ThermHabitat';

    public function __construct(private PageUrls $urls, private SiteContent $site)
    {
    }

    #[AsTwigFunction('page_meta')]
    public function for(HomeContent|Trade|City|Project|Page|Presentation $content): PageMeta
    {
        [$title, $text] = match (true) {
            $content instanceof HomeContent => [$content->heroTitle, $content->heroText],
            $content instanceof Project => [$content->title, $content->description ?? 'Chantier réalisé par ThermHabitat Plomberie : '.$content->title.'.'],
            $content instanceof Presentation => [$content->title, $content->summary],
            default => [$content->title, $content->intro],
        };
        // L'accueil sans image choisie montre le logo et la maison (images/partage.jpg).
        $image = $content->shareImage ?? match (true) {
            $content instanceof Project => ($content->photos->first() ?: null)?->media,
            $content instanceof HomeContent => null,
            default => $content->image ?? $this->site->home()->areaImage,
        };

        return new PageMeta(
            $content->seoTitle ?: $this->title((string) $title),
            $content->seoDescription ?: $this->shorten((string) $text, 155),
            $this->urls->url($content, true),
            $image,
        );
    }

    private function title(string $title): string
    {
        $title = $this->shorten($title, 60);

        return mb_strlen($title.self::BRAND) <= 60 ? $title.self::BRAND : $title;
    }

    private function shorten(string $html, int $length): string
    {
        $text = new UnicodeString(html_entity_decode(strip_tags(str_replace('<', ' <', $html))));

        $text = $text->collapseWhitespace()->trim();
        if ($text->length() <= $length) {
            return $text->toString();
        }
        // Coupe au dernier mot entier qui tient, points de suspension compris.
        $cut = $text->slice(0, $length);

        return $cut->beforeLast(' ')->trimEnd(' ,;:')->toString().'…';
    }
}
