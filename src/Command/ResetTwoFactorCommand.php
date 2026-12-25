<?php

namespace App\Command;

use App\Repository\UserRepository;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Component\Console\Attribute\AsCommand;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Input\InputArgument;
use Symfony\Component\Console\Input\InputInterface;
use Symfony\Component\Console\Output\OutputInterface;
use Symfony\Component\Console\Style\SymfonyStyle;

#[AsCommand('app:utilisateur:reinitialiser-2fa', 'Oublie la double authentification et les appareils de confiance d’un compte')]
final class ResetTwoFactorCommand extends Command
{
    public function __construct(private readonly UserRepository $users, private readonly EntityManagerInterface $em)
    {
        parent::__construct();
    }

    protected function configure(): void
    {
        $this->addArgument('email', InputArgument::REQUIRED, 'Adresse e-mail');
    }

    protected function execute(InputInterface $input, OutputInterface $output): int
    {
        $io = new SymfonyStyle($input, $output);
        $user = $this->users->findByEmail($input->getArgument('email'));
        if (null === $user) {
            $io->error('Aucun compte avec cette adresse.');

            return Command::FAILURE;
        }
        $user->resetTwoFactor();
        $this->em->flush();
        $io->success('Double authentification réinitialisée.');

        return Command::SUCCESS;
    }
}
