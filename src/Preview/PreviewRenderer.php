<?php

namespace App\Preview;

use App\Content\SiteContent;
use App\Entity\BusinessInfo;
use App\Entity\City;
use App\Entity\HomeContent;
use App\Entity\Page;
use App\Entity\Presentation;
use App\Entity\Project;
use App\Entity\Trade;
use App\Enum\ButtonStyle;
use App\Enum\Theme;
use App\Form\QuoteType;
use Symfony\Component\Form\FormFactoryInterface;
use Symfony\Component\HttpFoundation\Response;
use Twig\Environment;

/** Affiche la vraie page publique à partir d'un contenu en mémoire. N'enregistre jamais rien. */
final readonly class PreviewRenderer
{
    public function __construct(private Environment $twig, private SiteContent $site, private FormFactoryInterface $forms)
    {
    }

    public static function supports(string $class): bool
    {
        return \in_array($class, [HomeContent::class, Trade::class, City::class, Project::class, Page::class, BusinessInfo::class, Presentation::class], true);
    }

    public function render(object $content, ?Theme $theme = null, ?ButtonStyle $buttons = null): Response
    {
        if (null !== $theme || null !== $buttons) {
            $settings = clone $this->site->settings();
            $settings->theme = $theme ?? $settings->theme;
            $settings->buttonStyle = $buttons ?? $settings->buttonStyle;
            $this->site->override($settings);
        }
        if ($content instanceof BusinessInfo || $content instanceof HomeContent || $content instanceof Presentation) {
            $this->site->override($content);
        }
        if ($content instanceof BusinessInfo) {
            $content = $this->site->home();
        }
        if ($content instanceof Project) {
            $content->fillDefaults();
        }
        if ($content instanceof Trade || $content instanceof City || $content instanceof Project) {
            $content->ensureSlug();
        }

        $template = match (true) {
            $content instanceof HomeContent => 'home',
            $content instanceof Presentation => 'about',
            $content instanceof Trade => 'trade',
            $content instanceof City => 'city',
            $content instanceof Project => 'project',
            $content instanceof Page => $content->key->value,
            default => throw new \LogicException('Aucun aperçu pour '.$content::class),
        };

        return new Response(
            $this->twig->render("site/$template.html.twig", ['content' => $content, 'form' => $this->forms->create(QuoteType::class)->createView(), 'preview' => true]),
            headers: ['X-Robots-Tag' => 'noindex', 'Cache-Control' => 'no-store, private'],
        );
    }
}
