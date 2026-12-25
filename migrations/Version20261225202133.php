<?php

declare(strict_types=1);

namespace DoctrineMigrations;

use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;

/**
 * Auto-generated Migration: Please modify to your needs!
 */
final class Version20261225202133 extends AbstractMigration
{
    public function getDescription(): string
    {
        return '';
    }

    public function up(Schema $schema): void
    {
        // this up() migration is auto-generated, please modify it to your needs
        $this->addSql('CREATE TABLE quote_request (id INT AUTO_INCREMENT NOT NULL, submission_key VARCHAR(36) NOT NULL, intervention_label VARCHAR(220) DEFAULT NULL, seen_price VARCHAR(100) DEFAULT NULL, name VARCHAR(100) NOT NULL, phone VARCHAR(20) NOT NULL, email VARCHAR(180) DEFAULT NULL, town VARCHAR(100) NOT NULL, message LONGTEXT NOT NULL, status VARCHAR(255) NOT NULL, email_state VARCHAR(255) NOT NULL, created_at DATETIME NOT NULL, last_contact_at DATETIME NOT NULL, is_demo TINYINT NOT NULL, intervention_id INT DEFAULT NULL, UNIQUE INDEX UNIQ_D478271B5E755F65 (submission_key), INDEX IDX_D478271BDBBBD5CC (last_contact_at), INDEX IDX_D478271B8EAE3863 (intervention_id), PRIMARY KEY (id)) DEFAULT CHARACTER SET utf8mb4');
        $this->addSql('CREATE TABLE quote_request_photo (id INT AUTO_INCREMENT NOT NULL, token VARCHAR(40) NOT NULL, width INT NOT NULL, request_id INT NOT NULL, UNIQUE INDEX UNIQ_A0747C575F37A13B (token), INDEX IDX_A0747C57427EB8A5 (request_id), PRIMARY KEY (id)) DEFAULT CHARACTER SET utf8mb4');
        $this->addSql('ALTER TABLE quote_request ADD CONSTRAINT FK_D478271B8EAE3863 FOREIGN KEY (intervention_id) REFERENCES intervention (id) ON DELETE SET NULL');
        $this->addSql('ALTER TABLE quote_request_photo ADD CONSTRAINT FK_A0747C57427EB8A5 FOREIGN KEY (request_id) REFERENCES quote_request (id) ON DELETE CASCADE');
    }

    public function down(Schema $schema): void
    {
        // this down() migration is auto-generated, please modify it to your needs
        $this->addSql('ALTER TABLE quote_request DROP FOREIGN KEY FK_D478271B8EAE3863');
        $this->addSql('ALTER TABLE quote_request_photo DROP FOREIGN KEY FK_A0747C57427EB8A5');
        $this->addSql('DROP TABLE quote_request');
        $this->addSql('DROP TABLE quote_request_photo');
    }
}
