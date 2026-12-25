<?php

/** Routeur du serveur PHP intégré : fichiers publics, images d'essai, puis Symfony. */
$path = rawurldecode((string) parse_url($_SERVER['REQUEST_URI'], \PHP_URL_PATH));
$root = dirname(__DIR__, 2);
if (str_starts_with($path, '/medias/') && !str_contains($path, '..') && is_file($file = "$root/var/panther$path")) {
    header('Content-Type: '.mime_content_type($file));
    readfile($file);

    return true;
}
if ('/' !== $path && is_file("$root/public$path")) {
    return false;
}
$_SERVER['SCRIPT_FILENAME'] = "$root/public/index.php";
$_SERVER['SCRIPT_NAME'] = '/index.php';

require $_SERVER['SCRIPT_FILENAME'];
