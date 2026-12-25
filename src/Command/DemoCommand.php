<?php

namespace App\Command;

use App\Demo\DemoLoader;
use Symfony\Component\Console\Attribute\Argument;
use Symfony\Component\Console\Attribute\AsCommand;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Style\SymfonyStyle;
use Symfony\Component\DependencyInjection\Attribute\Autowire;

#[AsCommand('app:demo', 'Charge ou retire les exemples de la présentation')]
final readonly class DemoCommand
{
    public function __construct(private DemoLoader $loader, #[Autowire('%kernel.environment%')] private string $environment)
    {
    }

    public function __invoke(SymfonyStyle $io, #[Argument('charger ou vider')] string $action): int
    {
        if ('vider' === $action) {
            $io->success(\sprintf('%d exemple(s) retiré(s).', $this->loader->clear()));

            return Command::SUCCESS;
        }
        if ('charger' !== $action) {
            $io->error('Indiquez « charger » ou « vider ».');

            return Command::INVALID;
        }
        if ('prod' === $this->environment) {
            $io->error('Les exemples sont interdits sur le site en ligne.');

            return Command::FAILURE;
        }
        $this->loader->load();
        $io->success('Les exemples sont en place.');

        return Command::SUCCESS;
    }
}
