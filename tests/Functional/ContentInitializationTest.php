<?php

namespace App\Tests\Functional;

use App\Content\PublicationChecker;
use App\Entity\City;
use App\Entity\ContentRevision;
use App\Entity\Intervention;
use App\Entity\Page;
use App\Entity\Trade;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Console\Application;
use Symfony\Bundle\FrameworkBundle\Test\KernelTestCase;
use Symfony\Component\Console\Tester\CommandTester;
use Symfony\Component\HtmlSanitizer\HtmlSanitizerInterface;

final class ContentInitializationTest extends KernelTestCase
{
    private function initialize(): void
    {
        (new CommandTester((new Application(self::bootKernel()))->find('app:contenu:initialiser')))->execute([]);
    }

    public function testInitializationIsIdempotent(): void
    {
        $this->initialize();
        $em = self::getContainer()->get(EntityManagerInterface::class);
        $trade = $em->getRepository(Trade::class)->findOneBy(['slug' => 'chauffage']) ?? self::fail();
        $trade->intro = '<p>Texte de l’artisan</p>';
        $em->flush();

        $this->initialize();
        $em = self::getContainer()->get(EntityManagerInterface::class);
        self::assertSame(4, $em->getRepository(Trade::class)->count());
        self::assertSame(4, $em->getRepository(City::class)->count());
        self::assertSame(6, $em->getRepository(Page::class)->count());
        self::assertSame(11, $em->getRepository(Intervention::class)->count());
        self::assertSame('<p>Texte de l’artisan</p>', $em->getRepository(Trade::class)->findOneBy(['slug' => 'chauffage'])?->intro);
        self::assertGreaterThan(0, $em->getRepository(ContentRevision::class)->count(['contentClass' => 'Trade']));
    }

    public function testInitialContentIsPublishable(): void
    {
        $this->initialize();
        $em = self::getContainer()->get(EntityManagerInterface::class);
        foreach ([...$em->getRepository(Trade::class)->findAll(), ...$em->getRepository(City::class)->findAll()] as $content) {
            self::assertSame([], (new PublicationChecker())->problems($content), (string) $content);
        }
    }

    public function testRichTextIsCleaned(): void
    {
        $clean = self::getContainer()->get('html_sanitizer.sanitizer.site');
        self::assertInstanceOf(HtmlSanitizerInterface::class, $clean);
        $html = $clean->sanitize('<div class="x"><p style="color:red" onclick="a()">Bon<strong>jour</strong></p><script>alert(1)</script><a href="javascript:x">lien</a><a href="/chauffage">ok</a></div>');
        self::assertSame('<p>Bon<strong>jour</strong></p><a>lien</a><a href="/chauffage">ok</a>', $html);
    }
}
