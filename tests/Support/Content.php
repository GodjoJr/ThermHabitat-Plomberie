<?php

namespace App\Tests\Support;

use App\Command\InitializeContentCommand;
use App\Entity\Media;
use App\Enum\MediaOrigin;
use App\Media\MediaStorage;
use Symfony\Component\Console\Input\ArrayInput;
use Symfony\Component\Console\Output\NullOutput;
use Symfony\Component\DependencyInjection\ContainerInterface;
use Symfony\Component\HttpFoundation\File\File;

final class Content
{
    public static function initialize(ContainerInterface $container): void
    {
        $container->get(InitializeContentCommand::class)?->run(new ArrayInput([]), new NullOutput());
    }

    public static function media(ContainerInterface $container, string $alt = 'Une douche', MediaOrigin $origin = MediaOrigin::Own): Media
    {
        $media = $container->get(MediaStorage::class)->store(new File(Images::jpeg(900, 600)), $alt, $origin);
        $container->get('doctrine')->getManager()->flush();

        return $media;
    }
}
