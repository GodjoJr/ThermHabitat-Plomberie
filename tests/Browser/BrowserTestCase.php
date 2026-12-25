<?php

namespace App\Tests\Browser;

use Facebook\WebDriver\WebDriverDimension;
use Symfony\Component\Panther\Client;
use Symfony\Component\Panther\PantherTestCase;
use Symfony\Component\Process\Process;

abstract class BrowserTestCase extends PantherTestCase
{
    protected const ENV = ['APP_ENV' => 'panther', 'APP_DEBUG' => '1'];
    private static bool $ready = false;

    /** Base neuve, remplie comme pour une présentation. Une seule fois par lancement. */
    protected static function prepare(): void
    {
        if (self::$ready) {
            return;
        }
        self::console('doctrine:database:drop', '--force', '--if-exists');
        self::console('doctrine:database:create');
        self::console('doctrine:migrations:migrate');
        self::console('app:contenu:initialiser');
        self::console('app:demo', 'charger');
        self::console('cache:pool:clear', '--all');
        self::$ready = true;
    }

    protected static function console(string ...$arguments): string
    {
        $process = new Process([\PHP_BINARY, '-d', 'memory_limit=512M', 'bin/console', '--no-interaction', ...$arguments], \dirname(__DIR__, 2), self::ENV);

        return $process->mustRun()->getOutput();
    }

    protected static function browser(int $width, int $height = 900): Client
    {
        self::prepare();
        $client = self::createPantherClient(
            ['browser' => self::CHROME, 'router' => __DIR__.'/router.php', 'env' => self::ENV, 'readinessPath' => '/robots.txt'],
            [],
            ['chromedriver_arguments' => []],
        );
        $client->manage()->window()->setSize(new WebDriverDimension($width, $height));
        $client->manage()->deleteAllCookies();

        return $client;
    }
}
