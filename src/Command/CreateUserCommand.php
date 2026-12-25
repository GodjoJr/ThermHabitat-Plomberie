<?php

namespace App\Command;

use App\Entity\User;
use App\Repository\UserRepository;
use App\Security\PasswordRules;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Component\Console\Attribute\AsCommand;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Input\InputArgument;
use Symfony\Component\Console\Input\InputInterface;
use Symfony\Component\Console\Input\InputOption;
use Symfony\Component\Console\Output\OutputInterface;
use Symfony\Component\Console\Style\SymfonyStyle;
use Symfony\Component\PasswordHasher\Hasher\UserPasswordHasherInterface;
use Symfony\Component\Validator\Validator\ValidatorInterface;

#[AsCommand('app:utilisateur:creer', 'Crée un compte du back-office, ou change son mot de passe s’il existe déjà')]
final class CreateUserCommand extends Command
{
    public function __construct(
        private readonly UserRepository $users,
        private readonly EntityManagerInterface $em,
        private readonly UserPasswordHasherInterface $hasher,
        private readonly ValidatorInterface $validator,
    ) {
        parent::__construct();
    }

    protected function configure(): void
    {
        $this
            ->addArgument('email', InputArgument::REQUIRED, 'Adresse e-mail')
            ->addOption('role', null, InputOption::VALUE_REQUIRED, 'artisan ou admin', 'artisan')
            ->addOption('generer', null, InputOption::VALUE_NONE, 'Crée un mot de passe aléatoire et l’affiche une seule fois');
    }

    protected function execute(InputInterface $input, OutputInterface $output): int
    {
        $io = new SymfonyStyle($input, $output);
        $role = ['artisan' => User::ROLE_ARTISAN, 'admin' => User::ROLE_ADMIN][$input->getOption('role')] ?? null;
        if (null === $role) {
            $io->error('Le rôle doit être « artisan » ou « admin ».');

            return Command::INVALID;
        }

        $user = $this->users->findByEmail($input->getArgument('email')) ?? (new User())->setEmail($input->getArgument('email'));
        $user->setRole($role);
        $generated = $input->getOption('generer');
        $password = $generated ? rtrim(strtr(base64_encode(random_bytes(15)), '+/', '-_'), '=') : (string) $io->askHidden('Mot de passe (12 caractères au minimum)');

        $violations = $this->validator->validate($password, PasswordRules::constraints());
        $violations->addAll($this->validator->validate($user));
        if (\count($violations) > 0) {
            foreach ($violations as $violation) {
                $io->error((string) $violation->getMessage());
            }

            return Command::FAILURE;
        }

        $user->setPassword($this->hasher->hashPassword($user, $password));
        $this->em->persist($user);
        $this->em->flush();
        $io->success(\sprintf('Compte enregistré : %s', $user->getEmail()));
        if ($generated) {
            $io->writeln('Mot de passe, affiché une seule fois : <info>'.$password.'</info>');
        }

        return Command::SUCCESS;
    }
}
