<?php

declare(strict_types=1);

namespace DoctrineMigrations;

use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;

/**
 * Auto-generated Migration: Please modify to your needs!
 */
final class Version20261225205603 extends AbstractMigration
{
    private const SPOTS = [
        ['spot' => 'valve', 'slug' => 'depannage-plomberie', 'title' => 'Que faire en cas de fuite d’eau ?'],
        ['spot' => 'leak', 'slug' => 'depannage-plomberie', 'title' => 'Réparer une fuite'],
        ['spot' => 'drain', 'slug' => 'depannage-plomberie', 'title' => 'Déboucher une évacuation'],
        ['spot' => 'tap', 'slug' => 'depannage-plomberie', 'title' => 'Remplacer un robinet'],
        ['spot' => 'shower', 'slug' => 'salle-de-bain', 'title' => 'Remplacer une douche'],
        ['spot' => 'toilet', 'slug' => 'salle-de-bain', 'title' => 'Remplacer un WC'],
        ['spot' => 'basin', 'slug' => 'salle-de-bain', 'title' => 'Rénover toute la pièce'],
        ['spot' => 'cold_radiator', 'slug' => 'chauffage', 'title' => 'Un radiateur reste froid ?'],
        ['spot' => 'radiator', 'slug' => 'chauffage', 'title' => 'Remplacer un radiateur'],
        ['spot' => 'boiler_care', 'slug' => 'chauffage', 'title' => 'Entretenir une chaudière'],
        ['spot' => 'boiler', 'slug' => 'chauffage', 'title' => 'Remplacer une chaudière'],
        ['spot' => 'safety', 'slug' => 'chauffe-eau', 'title' => 'Réparer un chauffe-eau'],
        ['spot' => 'tank', 'slug' => 'chauffe-eau', 'title' => 'Remplacer un chauffe-eau'],
    ];

    public function getDescription(): string
    {
        return '';
    }

    public function up(Schema $schema): void
    {
        // this up() migration is auto-generated, please modify it to your needs
        $this->addSql('ALTER TABLE trade_section ADD spot VARCHAR(30) DEFAULT NULL');
        foreach (self::SPOTS as $row) {
            $this->addSql('UPDATE trade_section s JOIN trade t ON t.id = s.trade_id SET s.spot = :spot WHERE t.slug = :slug AND s.title = :title', $row);
        }
        // Complète aussi les versions déjà enregistrées, pour qu'un retour en arrière garde le dessin.
        $spots = array_column(self::SPOTS, 'spot', 'title');
        foreach ($this->connection->fetchAllAssociative("SELECT id, data FROM content_revision WHERE content_class = 'Trade'") as $row) {
            $data = json_decode((string) $row['data'], true, flags: \JSON_THROW_ON_ERROR);
            foreach ($data['sections'] ?? [] as $k => $section) {
                $data['sections'][$k]['spot'] ??= $spots[$section['title']] ?? null;
            }
            $this->addSql('UPDATE content_revision SET data = :data WHERE id = :id', ['data' => json_encode($data, \JSON_THROW_ON_ERROR), 'id' => $row['id']]);
        }
    }

    public function down(Schema $schema): void
    {
        // this down() migration is auto-generated, please modify it to your needs
        $this->addSql('ALTER TABLE trade_section DROP spot');
    }
}
