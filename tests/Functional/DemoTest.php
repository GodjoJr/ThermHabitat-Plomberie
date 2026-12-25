<?php

namespace App\Tests\Functional;

use App\Command\DemoCommand;
use App\Demo\DemoLoader;
use App\Entity\Intervention;
use App\Entity\Media;
use App\Entity\Project;
use App\Entity\QuoteRequest;
use App\Tests\Functional\Site\PagesTest;
use App\Tests\Support\AdminTestCase;
use Symfony\Component\Console\Input\ArrayInput;
use Symfony\Component\Console\Output\NullOutput;
use Symfony\Component\Console\Style\SymfonyStyle;

final class DemoTest extends AdminTestCase
{
    private function loader(): DemoLoader
    {
        return self::getContainer()->get(DemoLoader::class);
    }

    public function testDemoIsRefusedInProduction(): void
    {
        $io = new SymfonyStyle(new ArrayInput([]), new NullOutput());
        self::assertSame(1, (new DemoCommand($this->loader(), 'prod'))($io, 'charger'));
        self::assertSame(0, self::em()->getRepository(Project::class)->count());
    }

    public function testEveryPageIsCompleteAndLabelled(): void
    {
        $real = self::em()->getRepository(Intervention::class)->findOneBy(['name' => 'Remplacer un robinet']) ?? self::fail();
        [$real->priceMin, $real->priceMax] = [80, 180];
        self::em()->flush();
        $this->loader()->load();
        $this->loader()->load(); // Deux fois : aucun doublon
        self::assertSame(2, self::em()->getRepository(Project::class)->count());
        self::assertSame(2, self::em()->getRepository(QuoteRequest::class)->count());
        self::assertSame(22, self::em()->getRepository(Media::class)->count());

        $dir = self::getContainer()->getParameter('app.medias_dir');
        foreach ([...PagesTest::pages(), ['/realisations'], ['/realisations/exemple-salle-de-bain-a-beaumont']] as [$url]) {
            $crawler = $this->client->request('GET', $url);
            self::assertResponseIsSuccessful($url);
            $text = $crawler->filter('body')->text();
            foreach (['CONFIRMER', '…', '{{', 'u{', 'null', 'lorem'] as $placeholder) {
                self::assertStringNotContainsStringIgnoringCase($placeholder, $text, $url);
            }
            self::assertStringContainsString('Version de présentation', $text);
            foreach ($crawler->filter('img')->extract(['src', 'alt']) as [$src, $alt]) {
                self::assertFileExists($dir.substr($src, \strlen('/medias')), $url);
                self::assertNotSame('', $alt, $url);
            }
            if (!\in_array($url, ['/contact', '/mentions-legales', '/confidentialite', '/estimation'], true)) {
                self::assertGreaterThan(0, $crawler->filter('main img')->count(), "$url sans image");
            }
        }

        $list = $this->client->request('GET', '/estimation')->filter('[data-list]')->text();
        self::assertStringContainsString("90\u{00A0}€ et 300\u{00A0}€ (prix d’exemple)", $list);
        self::assertStringContainsString("80\u{00A0}€ et 180\u{00A0}€", $list);
        self::assertStringNotContainsString("180\u{00A0}€ (prix d’exemple)", $list, 'Un vrai prix n’est jamais remplacé.');
        self::assertCount(2, $this->client->request('GET', '/realisations')->filter('.card .demo'));
        self::assertStringContainsString('Tony Webster', $this->client->request('GET', '/mentions-legales')->filter('main')->text());
    }

    public function testClearingDemoKeepsRealContent(): void
    {
        $this->loader()->load();
        $this->loader()->clear();
        self::assertSame(0, self::em()->getRepository(Project::class)->count());
        self::assertSame(0, self::em()->getRepository(QuoteRequest::class)->count());
        self::assertSame(11, self::em()->getRepository(Intervention::class)->count());
        self::assertStringNotContainsString('exemple', $this->client->request('GET', '/estimation')->filter('main')->text());
    }
}
