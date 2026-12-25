<?php

namespace App\Command;

use App\Entity\BusinessInfo;
use App\Entity\City;
use App\Entity\EmergencyRate;
use App\Entity\HomeContent;
use App\Entity\Intervention;
use App\Entity\Page;
use App\Entity\Presentation;
use App\Entity\SiteSettings;
use App\Entity\Trade;
use App\Entity\TradeFaq;
use App\Entity\TradeSection;
use App\Enum\PageKey;
use App\Enum\Room;
use App\Enum\SceneSpot;
use App\Revision\Revisable;
use App\Revision\RevisionRecorder;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Component\Console\Attribute\AsCommand;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Input\InputInterface;
use Symfony\Component\Console\Output\OutputInterface;
use Symfony\Component\Console\Style\SymfonyStyle;
use Symfony\Component\DependencyInjection\Attribute\Autowire;
use Symfony\Component\Yaml\Yaml;

#[AsCommand('app:contenu:initialiser', 'Crée les textes de départ, sans toucher à ce qui existe déjà')]
final class InitializeContentCommand extends Command
{
    /** @var list<object> */
    private array $created = [];

    public function __construct(
        private readonly EntityManagerInterface $em,
        private readonly RevisionRecorder $revisions,
        #[Autowire('%kernel.project_dir%/data/contenu/site.yaml')] private readonly string $file,
    ) {
        parent::__construct();
    }

    protected function execute(InputInterface $input, OutputInterface $output): int
    {
        /** @var array<string, mixed> $data */
        $data = Yaml::parseFile($this->file);
        $this->created = [];

        $this->once(BusinessInfo::class, [], []);
        $this->once(SiteSettings::class, [], $data['settings']);
        $this->once(HomeContent::class, [], $data['home']);
        $this->once(Presentation::class, [], []);
        foreach ($data['pages'] as $row) {
            $key = PageKey::from($row['key']);
            $this->once(Page::class, ['key' => $key], ['key' => $key] + $row);
        }
        // Listes que l'administrateur peut modifier : jamais complétées une fois remplies.
        foreach (0 === $this->em->getRepository(City::class)->count() ? $data['cities'] : [] as $i => $row) {
            $this->once(City::class, ['slug' => $row['slug']], $row + ['position' => $i, 'published' => true]);
        }
        if (0 === $this->em->getRepository(EmergencyRate::class)->count()) {
            foreach ($data['emergencyRates'] as $i => $row) {
                $this->create(EmergencyRate::class, $row + ['position' => $i]);
            }
        }
        foreach (0 === $this->em->getRepository(Trade::class)->count() ? $data['trades'] : [] as $i => $row) {
            [$sections, $faqs, $interventions] = [$row['sections'], $row['faqs'], $row['interventions']];
            unset($row['sections'], $row['faqs'], $row['interventions']);
            $trade = $this->once(Trade::class, ['slug' => $row['slug']], ['room' => Room::from($row['room'])] + $row + ['position' => $i, 'published' => true]);
            if (null === $trade) {
                continue;
            }
            foreach ($sections as $j => $section) {
                $trade->addSection($this->fill(new TradeSection(), ['spot' => isset($section['spot']) ? SceneSpot::from($section['spot']) : null] + $section + ['position' => $j]));
            }
            foreach ($faqs as $j => $faq) {
                $trade->addFaq($this->fill(new TradeFaq(), $faq + ['position' => $j]));
            }
            foreach ($interventions as $j => $intervention) {
                $this->create(Intervention::class, $intervention + ['trade' => $trade, 'position' => $j]);
            }
        }
        $this->em->flush();
        foreach ($this->created as $entity) {
            if ($entity instanceof Revisable) {
                $this->revisions->record($entity);
            }
        }

        (new SymfonyStyle($input, $output))->success(\sprintf('%d contenus créés.', \count($this->created)));

        return Command::SUCCESS;
    }

    /**
     * @template T of object
     *
     * @param class-string<T>      $class
     * @param array<string, mixed> $criteria
     * @param array<string, mixed> $values
     *
     * @return T|null null si le contenu existait déjà
     *
     * @phpstan-impure
     */
    private function once(string $class, array $criteria, array $values): ?object
    {
        return null === $this->em->getRepository($class)->findOneBy($criteria) ? $this->create($class, $values) : null;
    }

    /**
     * @template T of object
     *
     * @param class-string<T>      $class
     * @param array<string, mixed> $values
     *
     * @return T
     *
     * @phpstan-impure
     */
    private function create(string $class, array $values): object
    {
        $entity = $this->fill(new $class(), $values);
        $this->em->persist($entity);
        $this->created[] = $entity;

        return $entity;
    }

    /**
     * @template T of object
     *
     * @param T                    $entity
     * @param array<string, mixed> $values
     *
     * @return T
     */
    private function fill(object $entity, array $values): object
    {
        foreach ($values as $property => $value) {
            $entity->$property = $value;
        }

        return $entity;
    }
}
