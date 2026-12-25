<?php

namespace App\Demo;

use App\Content\SiteContent;
use App\Entity\City;
use App\Entity\EmergencyRate;
use App\Entity\Intervention;
use App\Entity\Media;
use App\Entity\Presentation;
use App\Entity\Project;
use App\Entity\ProjectPhoto;
use App\Entity\QuoteRequest;
use App\Entity\Trade;
use App\Enum\EmailState;
use App\Enum\MediaOrigin;
use App\Enum\PageKey;
use App\Enum\ProjectStage;
use App\Media\MediaStorage;
use App\Quote\QuotePhotoStorage;
use App\Revision\Revisable;
use App\Revision\RevisionRecorder;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Component\DependencyInjection\Attribute\Autowire;
use Symfony\Component\HttpFoundation\File\File;
use Symfony\Component\Yaml\Yaml;

/** Remplit le site pour une présentation, sans jamais remplacer un vrai contenu. */
final class DemoLoader
{
    /** @var array<string, Media> */
    private array $medias = [];
    /** @var array<int, Revisable> */
    private array $changed = [];

    public function __construct(
        private readonly EntityManagerInterface $em,
        private readonly SiteContent $site,
        private readonly MediaStorage $storage,
        private readonly QuotePhotoStorage $quotePhotos,
        private readonly RevisionRecorder $revisions,
        #[Autowire('%kernel.project_dir%/data')] private readonly string $data,
    ) {
    }

    public function load(): void
    {
        /** @var array<string, mixed> $demo */
        $demo = Yaml::parseFile($this->data.'/demo/demo.yaml');
        $this->clear();
        $this->medias = $this->changed = [];
        $this->placePhotos($demo['photos']);

        $business = $this->site->business();
        if (null === $business->phone) {
            [$business->phone, $business->isDemo] = [$demo['phone'], true];
            $this->change($business);
        }
        $about = $this->em->getRepository(Presentation::class)->findOneBy([]) ?? new Presentation();
        if (null === $about->firstName && null === $about->summary) {
            foreach ($demo['presentation'] as $field => $text) {
                $about->$field = $text;
            }
            $about->published = $about->isDemo = true;
            $this->em->persist($about);
            $this->change($about);
        }
        foreach ($demo['prices'] as $name => [$min, $max]) {
            foreach ($this->em->getRepository(Intervention::class)->findBy(['name' => $name]) as $item) {
                if (!$item->hasPricingDecision()) {
                    [$item->priceMin, $item->priceMax, $item->isDemo] = [$min, $max, true];
                    $this->change($item);
                }
            }
        }
        foreach ($this->em->getRepository(EmergencyRate::class)->findBy([], ['position' => 'ASC']) as $i => $rate) {
            if (null === $rate->amount && isset($demo['rates'][$i])) {
                [$rate->amount, $rate->isDemo] = [$demo['rates'][$i], true];
                $this->change($rate);
            }
        }
        foreach ($demo['projects'] as $row) {
            $this->addProject($row);
        }
        foreach ($demo['quotes'] as $row) {
            $this->addQuote($row);
        }
        $this->em->flush();
        foreach ($this->changed as $content) {
            $this->revisions->record($content);
        }
    }

    /** Retire tous les exemples. Les images libres de droits et les textes restent. */
    public function clear(): int
    {
        $count = 0;
        foreach ($this->em->getRepository(Intervention::class)->findBy(['isDemo' => true]) as $item) {
            [$item->priceMin, $item->priceMax, $item->isDemo] = [null, null, false];
            ++$count;
        }
        foreach ($this->em->getRepository(EmergencyRate::class)->findBy(['isDemo' => true]) as $rate) {
            [$rate->amount, $rate->isDemo] = [null, false];
            ++$count;
        }
        $business = $this->site->business();
        if ($business->isDemo) {
            [$business->phone, $business->isDemo] = [$business->hasExamplePhone() ? null : $business->phone, false];
            ++$count;
        }
        foreach ($this->em->getRepository(Presentation::class)->findBy(['isDemo' => true]) as $about) {
            // Ce que l'artisan a déjà écrit reste en place.
            foreach ($about->exampleFields() as $field) {
                $about->$field = null;
            }
            $about->published = $about->published && null !== $about->firstName && null !== $about->summary;
            $about->isDemo = false;
            ++$count;
        }
        foreach ($this->em->getRepository(Project::class)->findBy(['isDemo' => true]) as $project) {
            $this->em->remove($project);
            ++$count;
        }
        foreach ($this->em->getRepository(QuoteRequest::class)->findBy(['isDemo' => true]) as $quote) {
            $this->quotePhotos->delete($quote);
            $this->em->remove($quote);
            ++$count;
        }
        $this->em->flush();

        return $count;
    }

    /** @param array<string, array<string, mixed>> $photos */
    private function placePhotos(array $photos): void
    {
        $home = $this->site->home();
        foreach ($photos['home'] as $field => $name) {
            if (null === $home->$field) {
                $home->$field = $this->media($name);
                $this->change($home);
            }
        }
        foreach (['trades' => Trade::class, 'cities' => City::class] as $group => $class) {
            foreach ($photos[$group] as $slug => $name) {
                $content = $this->em->getRepository($class)->findOneBy(['slug' => $slug]);
                if (null !== $content && null === $content->image) {
                    $content->image = $this->media($name);
                    $this->change($content);
                }
            }
        }
        foreach ($photos['sections'] ?? [] as $slug => $spots) {
            $trade = $this->em->getRepository(Trade::class)->findOneBy(['slug' => $slug]);
            foreach ($trade->sections ?? [] as $section) {
                $name = null === $section->spot ? null : ($spots[$section->spot->value] ?? null);
                if (null !== $trade && null !== $name && null === $section->image) {
                    $section->image = $this->media($name);
                    $this->change($trade);
                }
            }
        }
        foreach ($photos['pages'] as $key => $name) {
            $page = $this->site->page(PageKey::from($key));
            if (null === $page->image) {
                $page->image = $this->media($name);
                $this->change($page);
            }
        }
    }

    private function media(string $name): Media
    {
        if (isset($this->medias[$name])) {
            return $this->medias[$name];
        }
        $credit = Yaml::parseFile($this->data.'/photos/credits.yaml')[$name];
        $media = $this->em->getRepository(Media::class)->findOneBy(['sourceUrl' => $credit['sourceUrl']]);
        if (null === $media) {
            $media = $this->storage->store(new File("$this->data/photos/$name.jpg"), $credit['alt'], MediaOrigin::FreeLicense);
            foreach (['author', 'license', 'licenseUrl', 'sourceUrl', 'focalX', 'focalY'] as $field) {
                $media->$field = $credit[$field];
            }
            $this->em->flush();
        }

        return $this->medias[$name] = $media;
    }

    /** @param array<string, mixed> $row */
    private function addProject(array $row): void
    {
        $project = new Project();
        $project->trade = $this->em->getRepository(Trade::class)->findOneBy(['slug' => $row['trade']]);
        $project->city = $this->em->getRepository(City::class)->findOneBy(['slug' => $row['city']]);
        if (null === $project->trade) {
            return;
        }
        $project->description = $row['description'];
        $project->completedOn = new \DateTimeImmutable($row['completedOn']);
        $project->published = $project->isDemo = true;
        foreach ($row['photos'] as $i => $line) {
            $photo = new ProjectPhoto();
            [$photo->media, $photo->caption, $photo->stage, $photo->position] = [$this->media($line['media']), $line['caption'], ProjectStage::from($line['stage']), $i];
            $project->addPhoto($photo);
        }
        $project->fillDefaults();
        $project->slug = 'exemple-'.Project::slugify($project->title);
        $this->em->persist($project);
    }

    /** @param array<string, mixed> $row */
    private function addQuote(array $row): void
    {
        $quote = new QuoteRequest();
        $quote->submissionKey = 'exemple-'.bin2hex(random_bytes(8));
        [$quote->name, $quote->phone, $quote->email, $quote->town, $quote->message] = [$row['name'], $row['phone'], $row['email'] ?? null, $row['town'], $row['message']];
        $quote->chooseIntervention($this->em->getRepository(Intervention::class)->findOneBy(['name' => $row['intervention']]));
        $quote->createdAt = $quote->lastContactAt = new \DateTimeImmutable("-{$row['hours']} hours");
        $quote->emailState = EmailState::Sent;
        $quote->isDemo = true;
        $this->quotePhotos->store($quote, new File("$this->data/photos/{$row['photo']}.jpg"));
        $this->em->persist($quote);
    }

    private function change(Revisable $content): void
    {
        $this->changed[spl_object_id($content)] = $content;
    }
}
