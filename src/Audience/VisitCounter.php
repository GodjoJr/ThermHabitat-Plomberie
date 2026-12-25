<?php

namespace App\Audience;

use App\Content\SiteContent;
use App\Enum\PageKey;
use App\Seo\PageUrls;
use Doctrine\DBAL\Connection;
use Psr\Clock\ClockInterface;

/** Compte les visites sans cookie et sans rien retenir du visiteur. */
final readonly class VisitCounter
{
    public function __construct(private Connection $db, private ClockInterface $clock, private SiteContent $site, private PageUrls $urls)
    {
    }

    public function add(VisitEvent $event, string $path): void
    {
        $this->db->executeStatement(
            'INSERT INTO daily_count (day, event, path, total) VALUES (:day, :event, :path, 1) ON DUPLICATE KEY UPDATE total = total + 1',
            ['day' => $this->today()->format('Y-m-d'), 'event' => $event->value, 'path' => $path],
        );
    }

    /** @return array<string, string> nom de chaque page publiée, par adresse */
    public function pages(): array
    {
        $pages = [];
        foreach ([$this->site->home(), ...$this->site->trades(), ...$this->site->cities(), ...$this->site->projects(), ...array_map($this->site->page(...), PageKey::cases())] as $content) {
            $pages[$this->urls->url($content)] = $content instanceof \App\Entity\HomeContent ? 'Accueil' : ($content instanceof \App\Entity\Page ? $content->key->label() : (string) $content);
        }

        if (null !== $about = $this->site->about()) {
            $pages[$this->urls->url($about)] = 'À propos';
        }

        return $pages;
    }

    /** @return array<string, int> total par action sur $days jours, en finissant il y a $ago jours */
    public function totals(int $days = 30, int $ago = 0): array
    {
        $rows = $this->db->executeQuery('SELECT event, SUM(total) FROM daily_count WHERE day > :from AND day <= :to GROUP BY event', $this->period($days, $ago))->fetchAllKeyValue();
        $totals = [];
        foreach (VisitEvent::cases() as $event) {
            $totals[$event->value] = (int) ($rows[$event->value] ?? 0);
        }

        return $totals;
    }

    /** @return array<string, array<string, int>> totaux par adresse puis par action, les pages les plus vues d'abord */
    public function byPage(int $days = 30): array
    {
        $table = [];
        $rows = $this->db->executeQuery('SELECT path, event, SUM(total) AS total FROM daily_count WHERE day > :from AND day <= :to GROUP BY path, event ORDER BY path', $this->period($days, 0))->fetchAllAssociative();
        foreach ($rows as $row) {
            $table[(string) $row['path']][(string) $row['event']] = (int) $row['total'];
        }
        uasort($table, static fn (array $a, array $b) => ($b[VisitEvent::View->value] ?? 0) <=> ($a[VisitEvent::View->value] ?? 0));

        return $table;
    }

    /** @return array{from: string, to: string} */
    private function period(int $days, int $ago): array
    {
        $to = $this->today()->modify("-$ago days");

        return ['from' => $to->modify("-$days days")->format('Y-m-d'), 'to' => $to->format('Y-m-d')];
    }

    private function today(): \DateTimeImmutable
    {
        return $this->clock->now()->setTimezone(new \DateTimeZone('Europe/Paris'));
    }
}
