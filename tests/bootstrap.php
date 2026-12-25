<?php

use Symfony\Component\Dotenv\Dotenv;

require dirname(__DIR__).'/vendor/autoload.php';

if (method_exists(Dotenv::class, 'bootEnv')) {
    (new Dotenv())->bootEnv(dirname(__DIR__).'/.env');
}

if ($_SERVER['APP_DEBUG']) {
    umask(0000);
}

// Base de test à jour avec les textes de départ ; chaque test est ensuite annulé par une transaction.
$console = escapeshellarg(\PHP_BINARY).' '.escapeshellarg(dirname(__DIR__).'/bin/console').' --env=test --no-interaction --quiet ';
if ('test' === $_SERVER['APP_ENV'] && !getenv('TESTS_SANS_PREPARATION')) {
    foreach (['doctrine:migrations:migrate --allow-no-migration', 'app:contenu:initialiser'] as $command) {
        passthru($console.$command, $status);
        if (0 !== $status) {
            exit("Préparation de la base de test impossible : $command\n");
        }
    }
}
