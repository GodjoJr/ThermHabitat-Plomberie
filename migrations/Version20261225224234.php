<?php

declare(strict_types=1);

namespace DoctrineMigrations;

use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;

/**
 * Auto-generated Migration: Please modify to your needs!
 */
final class Version20261225224234 extends AbstractMigration
{
    public function getDescription(): string
    {
        return '';
    }

    public function up(Schema $schema): void
    {
        // this up() migration is auto-generated, please modify it to your needs
        $this->addSql('CREATE TABLE presentation (id INT AUTO_INCREMENT NOT NULL, first_name VARCHAR(60) DEFAULT NULL, summary LONGTEXT DEFAULT NULL, title VARCHAR(150) NOT NULL, body LONGTEXT DEFAULT NULL, qualifications LONGTEXT DEFAULT NULL, published TINYINT NOT NULL, is_demo TINYINT NOT NULL, seo_title VARCHAR(60) DEFAULT NULL, seo_description VARCHAR(155) DEFAULT NULL, image_id INT DEFAULT NULL, share_image_id INT DEFAULT NULL, INDEX IDX_9B66E8933DA5256D (image_id), INDEX IDX_9B66E893C45E96A8 (share_image_id), PRIMARY KEY (id)) DEFAULT CHARACTER SET utf8mb4');
        $this->addSql('ALTER TABLE presentation ADD CONSTRAINT FK_9B66E8933DA5256D FOREIGN KEY (image_id) REFERENCES media (id) ON DELETE SET NULL');
        $this->addSql('ALTER TABLE presentation ADD CONSTRAINT FK_9B66E893C45E96A8 FOREIGN KEY (share_image_id) REFERENCES media (id) ON DELETE SET NULL');
    }

    public function down(Schema $schema): void
    {
        // this down() migration is auto-generated, please modify it to your needs
        $this->addSql('ALTER TABLE presentation DROP FOREIGN KEY FK_9B66E8933DA5256D');
        $this->addSql('ALTER TABLE presentation DROP FOREIGN KEY FK_9B66E893C45E96A8');
        $this->addSql('DROP TABLE presentation');
    }
}
