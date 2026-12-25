<?php

namespace App\Tests\Browser;

use App\Enum\Theme;
use PHPUnit\Framework\Attributes\DataProvider;

final class AccessibilityTest extends BrowserTestCase
{
    /** @return iterable<string, array{string}> */
    public static function pages(): iterable
    {
        foreach (['/', '/salle-de-bain', '/estimation', '/plombier-beaumont', '/zone-intervention', '/realisations', '/realisations/exemple-salle-de-bain-a-beaumont', '/a-propos', '/contact', '/mentions-legales', '/gestion/connexion'] as $url) {
            yield $url => [$url];
        }
    }

    /** Preuve que l'outil voit bien les défauts. */
    public function testToolDetectsProblems(): void
    {
        $client = self::browser(390);
        $client->request('GET', '/contact');
        $client->executeScript((string) file_get_contents(__DIR__.'/axe/axe.min.js'));
        $issues = $client->executeAsyncScript('const done = arguments[0]; document.querySelector("h1").style.color = "#dddddd"; axe.run().then((result) => done(result.violations.map((violation) => violation.id)));');
        self::assertContains('color-contrast', $issues);
    }

    #[DataProvider('pages')]
    public function testNoSeriousIssueInAnyTheme(string $url): void
    {
        $client = self::browser(390);
        $client->request('GET', $url);
        $client->executeScript((string) file_get_contents(__DIR__.'/axe/axe.min.js'));
        foreach (Theme::cases() as $theme) {
            /** @var list<string> $issues */
            $issues = $client->executeAsyncScript(<<<'JS'
                const [theme, done] = arguments;
                document.documentElement.dataset.theme = theme;
                await new Promise((next) => setTimeout(next, 450));
                axe.run({ runOnly: ['wcag2a', 'wcag2aa', 'wcag21a', 'wcag21aa', 'best-practice'] }).then((result) => done(result.passes.length < 15 ? ['axe n’a presque rien contrôlé'] : result.violations
                    .filter((violation) => ['serious', 'critical'].includes(violation.impact))
                    .map((violation) => `${violation.id} : ${violation.nodes.map((node) => node.html.slice(0, 160)).join(' | ')}`)));
                JS, [$theme->value]);
            self::assertSame([], $issues, "$url, thème $theme->value");
        }
        self::assertLessThanOrEqual(0, $client->executeScript('return document.documentElement.scrollWidth - innerWidth'), 'La page déborde sur téléphone.');
    }
}
