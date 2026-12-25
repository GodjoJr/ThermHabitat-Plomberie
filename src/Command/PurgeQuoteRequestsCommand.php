<?php

namespace App\Command;

use App\Entity\QuoteRequest;
use App\Quote\QuotePhotoStorage;
use App\Quote\QuoteRetention;
use Doctrine\ORM\EntityManagerInterface;
use Psr\Clock\ClockInterface;
use Symfony\Component\Console\Attribute\AsCommand;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Input\InputInterface;
use Symfony\Component\Console\Input\InputOption;
use Symfony\Component\Console\Output\OutputInterface;
use Symfony\Component\Console\Style\SymfonyStyle;

#[AsCommand('app:demandes:purger', 'Supprime les demandes de devis et leurs photos trois ans après le dernier contact')]
final class PurgeQuoteRequestsCommand extends Command
{
    public function __construct(private readonly EntityManagerInterface $em, private readonly QuotePhotoStorage $photos, private readonly ClockInterface $clock)
    {
        parent::__construct();
    }

    protected function configure(): void
    {
        $this->addOption('simulation', null, InputOption::VALUE_NONE, 'Compte sans rien supprimer');
    }

    protected function execute(InputInterface $input, OutputInterface $output): int
    {
        /** @var list<QuoteRequest> $expired */
        $expired = $this->em->getRepository(QuoteRequest::class)->createQueryBuilder('q')
            ->where('q.lastContactAt <= :limit')->setParameter('limit', $this->clock->now()->modify('-'.QuoteRetention::PERIOD))
            ->getQuery()->getResult();
        if (!$input->getOption('simulation')) {
            foreach ($expired as $request) {
                $this->photos->delete($request);
                $this->em->remove($request);
            }
            $this->em->flush();
        }
        (new SymfonyStyle($input, $output))->success(\sprintf('%d demande(s) %s.', \count($expired), $input->getOption('simulation') ? 'à supprimer' : 'supprimée(s)'));

        return Command::SUCCESS;
    }
}
