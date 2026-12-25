<?php

declare(strict_types=1);

namespace DoctrineMigrations;

use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;

/**
 * Auto-generated Migration: Please modify to your needs!
 */
final class Version20261225200953 extends AbstractMigration
{
    public function getDescription(): string
    {
        return '';
    }

    public function up(Schema $schema): void
    {
        // this up() migration is auto-generated, please modify it to your needs
        $this->addSql('CREATE TABLE business_info (id INT AUTO_INCREMENT NOT NULL, phone VARCHAR(20) DEFAULT NULL, hours LONGTEXT DEFAULT NULL, notice LONGTEXT DEFAULT NULL, PRIMARY KEY (id)) DEFAULT CHARACTER SET utf8mb4');
        $this->addSql('CREATE TABLE city (id INT AUTO_INCREMENT NOT NULL, name VARCHAR(80) NOT NULL, title VARCHAR(150) NOT NULL, intro LONGTEXT NOT NULL, body LONGTEXT NOT NULL, source VARCHAR(200) DEFAULT NULL, position INT NOT NULL, published TINYINT NOT NULL, seo_title VARCHAR(60) DEFAULT NULL, seo_description VARCHAR(155) DEFAULT NULL, slug VARCHAR(120) NOT NULL, image_id INT DEFAULT NULL, share_image_id INT DEFAULT NULL, UNIQUE INDEX UNIQ_2D5B0234989D9B62 (slug), INDEX IDX_2D5B02343DA5256D (image_id), INDEX IDX_2D5B0234C45E96A8 (share_image_id), PRIMARY KEY (id)) DEFAULT CHARACTER SET utf8mb4');
        $this->addSql('CREATE TABLE content_revision (id INT AUTO_INCREMENT NOT NULL, content_class VARCHAR(60) NOT NULL, content_id INT NOT NULL, label VARCHAR(200) NOT NULL, data JSON NOT NULL, created_at DATETIME NOT NULL, author VARCHAR(180) DEFAULT NULL, INDEX IDX_3FD4FF236884D4D84A0A3ED (content_class, content_id), PRIMARY KEY (id)) DEFAULT CHARACTER SET utf8mb4');
        $this->addSql('CREATE TABLE emergency_rate (id INT AUTO_INCREMENT NOT NULL, label VARCHAR(120) NOT NULL, amount NUMERIC(8, 2) DEFAULT NULL, details VARCHAR(200) DEFAULT NULL, position INT NOT NULL, is_demo TINYINT NOT NULL, PRIMARY KEY (id)) DEFAULT CHARACTER SET utf8mb4');
        $this->addSql('CREATE TABLE home_content (id INT AUTO_INCREMENT NOT NULL, hero_title VARCHAR(120) NOT NULL, hero_text VARCHAR(200) NOT NULL, intro_title VARCHAR(120) NOT NULL, intro_text LONGTEXT NOT NULL, estimate_title VARCHAR(120) NOT NULL, estimate_text VARCHAR(300) NOT NULL, steps_title VARCHAR(120) NOT NULL, step1_title VARCHAR(80) NOT NULL, step1_text VARCHAR(300) NOT NULL, step2_title VARCHAR(80) NOT NULL, step2_text VARCHAR(300) NOT NULL, step3_title VARCHAR(80) NOT NULL, step3_text VARCHAR(300) NOT NULL, step4_title VARCHAR(80) NOT NULL, step4_text VARCHAR(300) NOT NULL, projects_title VARCHAR(120) NOT NULL, reviews_title VARCHAR(120) NOT NULL, area_title VARCHAR(120) NOT NULL, area_text LONGTEXT NOT NULL, seo_title VARCHAR(60) DEFAULT NULL, seo_description VARCHAR(155) DEFAULT NULL, intro_image_id INT DEFAULT NULL, area_image_id INT DEFAULT NULL, share_image_id INT DEFAULT NULL, INDEX IDX_4BE5FBF153A7A5A7 (intro_image_id), INDEX IDX_4BE5FBF1FEAA7BA5 (area_image_id), INDEX IDX_4BE5FBF1C45E96A8 (share_image_id), PRIMARY KEY (id)) DEFAULT CHARACTER SET utf8mb4');
        $this->addSql('CREATE TABLE intervention (id INT AUTO_INCREMENT NOT NULL, name VARCHAR(120) NOT NULL, price_min INT DEFAULT NULL, price_max INT DEFAULT NULL, quote_only TINYINT NOT NULL, factors VARCHAR(300) DEFAULT NULL, position INT NOT NULL, active TINYINT NOT NULL, is_demo TINYINT NOT NULL, trade_id INT NOT NULL, INDEX IDX_D11814ABC2D9760 (trade_id), PRIMARY KEY (id)) DEFAULT CHARACTER SET utf8mb4');
        $this->addSql('CREATE TABLE media (id INT AUTO_INCREMENT NOT NULL, token VARCHAR(40) NOT NULL, alt VARCHAR(200) NOT NULL, width INT NOT NULL, height INT NOT NULL, widths JSON NOT NULL, focal_x INT NOT NULL, focal_y INT NOT NULL, origin VARCHAR(255) NOT NULL, author VARCHAR(150) DEFAULT NULL, license VARCHAR(100) DEFAULT NULL, license_url VARCHAR(500) DEFAULT NULL, source_url VARCHAR(500) DEFAULT NULL, created_at DATETIME NOT NULL, UNIQUE INDEX UNIQ_6A2CA10C5F37A13B (token), PRIMARY KEY (id)) DEFAULT CHARACTER SET utf8mb4');
        $this->addSql('CREATE TABLE page (id INT AUTO_INCREMENT NOT NULL, page_key VARCHAR(255) NOT NULL, title VARCHAR(150) NOT NULL, intro LONGTEXT DEFAULT NULL, body LONGTEXT DEFAULT NULL, seo_title VARCHAR(60) DEFAULT NULL, seo_description VARCHAR(155) DEFAULT NULL, image_id INT DEFAULT NULL, share_image_id INT DEFAULT NULL, UNIQUE INDEX UNIQ_140AB620462FA338 (page_key), INDEX IDX_140AB6203DA5256D (image_id), INDEX IDX_140AB620C45E96A8 (share_image_id), PRIMARY KEY (id)) DEFAULT CHARACTER SET utf8mb4');
        $this->addSql('CREATE TABLE project (id INT AUTO_INCREMENT NOT NULL, title VARCHAR(150) NOT NULL, town VARCHAR(80) DEFAULT NULL, description LONGTEXT DEFAULT NULL, completed_on DATE DEFAULT NULL, published TINYINT NOT NULL, is_demo TINYINT NOT NULL, seo_title VARCHAR(60) DEFAULT NULL, seo_description VARCHAR(155) DEFAULT NULL, slug VARCHAR(120) NOT NULL, trade_id INT NOT NULL, city_id INT DEFAULT NULL, share_image_id INT DEFAULT NULL, UNIQUE INDEX UNIQ_2FB3D0EE989D9B62 (slug), INDEX IDX_2FB3D0EEC2D9760 (trade_id), INDEX IDX_2FB3D0EE8BAC62AF (city_id), INDEX IDX_2FB3D0EEC45E96A8 (share_image_id), PRIMARY KEY (id)) DEFAULT CHARACTER SET utf8mb4');
        $this->addSql('CREATE TABLE project_photo (id INT AUTO_INCREMENT NOT NULL, caption VARCHAR(200) DEFAULT NULL, stage VARCHAR(255) DEFAULT NULL, position INT NOT NULL, project_id INT NOT NULL, media_id INT DEFAULT NULL, INDEX IDX_7E28D86166D1F9C (project_id), INDEX IDX_7E28D86EA9FDD75 (media_id), PRIMARY KEY (id)) DEFAULT CHARACTER SET utf8mb4');
        $this->addSql('CREATE TABLE reset_password_request (id INT AUTO_INCREMENT NOT NULL, selector VARCHAR(20) NOT NULL, hashed_token VARCHAR(100) NOT NULL, requested_at DATETIME NOT NULL, expires_at DATETIME NOT NULL, user_id INT NOT NULL, INDEX IDX_7CE748AA76ED395 (user_id), PRIMARY KEY (id)) DEFAULT CHARACTER SET utf8mb4');
        $this->addSql('CREATE TABLE review (id INT AUTO_INCREMENT NOT NULL, author VARCHAR(80) NOT NULL, body LONGTEXT NOT NULL, rating INT NOT NULL, source VARCHAR(80) NOT NULL, given_on DATE NOT NULL, url VARCHAR(500) DEFAULT NULL, published TINYINT NOT NULL, PRIMARY KEY (id)) DEFAULT CHARACTER SET utf8mb4');
        $this->addSql('CREATE TABLE site_settings (id INT AUTO_INCREMENT NOT NULL, theme VARCHAR(255) NOT NULL, company_name VARCHAR(150) DEFAULT NULL, legal_status VARCHAR(150) DEFAULT NULL, owner_name VARCHAR(150) DEFAULT NULL, siret VARCHAR(20) DEFAULT NULL, registration VARCHAR(150) DEFAULT NULL, vat_number VARCHAR(150) DEFAULT NULL, legal_address VARCHAR(255) DEFAULT NULL, insurance LONGTEXT DEFAULT NULL, mediator LONGTEXT DEFAULT NULL, host LONGTEXT DEFAULT NULL, notification_email VARCHAR(180) DEFAULT NULL, public_email VARCHAR(180) DEFAULT NULL, PRIMARY KEY (id)) DEFAULT CHARACTER SET utf8mb4');
        $this->addSql('CREATE TABLE trade (id INT AUTO_INCREMENT NOT NULL, name VARCHAR(80) NOT NULL, title VARCHAR(150) NOT NULL, summary VARCHAR(200) NOT NULL, intro LONGTEXT NOT NULL, button_label VARCHAR(60) NOT NULL, room VARCHAR(255) DEFAULT NULL, position INT NOT NULL, published TINYINT NOT NULL, emergency TINYINT NOT NULL, seo_title VARCHAR(60) DEFAULT NULL, seo_description VARCHAR(155) DEFAULT NULL, slug VARCHAR(120) NOT NULL, image_id INT DEFAULT NULL, share_image_id INT DEFAULT NULL, UNIQUE INDEX UNIQ_7E1A4366729F519B (room), UNIQUE INDEX UNIQ_7E1A4366989D9B62 (slug), INDEX IDX_7E1A43663DA5256D (image_id), INDEX IDX_7E1A4366C45E96A8 (share_image_id), PRIMARY KEY (id)) DEFAULT CHARACTER SET utf8mb4');
        $this->addSql('CREATE TABLE trade_faq (id INT AUTO_INCREMENT NOT NULL, question VARCHAR(200) NOT NULL, answer LONGTEXT NOT NULL, position INT NOT NULL, trade_id INT NOT NULL, INDEX IDX_CE955190C2D9760 (trade_id), PRIMARY KEY (id)) DEFAULT CHARACTER SET utf8mb4');
        $this->addSql('CREATE TABLE trade_section (id INT AUTO_INCREMENT NOT NULL, title VARCHAR(150) NOT NULL, body LONGTEXT NOT NULL, position INT NOT NULL, trade_id INT NOT NULL, image_id INT DEFAULT NULL, INDEX IDX_DEF32219C2D9760 (trade_id), INDEX IDX_DEF322193DA5256D (image_id), PRIMARY KEY (id)) DEFAULT CHARACTER SET utf8mb4');
        $this->addSql('CREATE TABLE user (id INT AUTO_INCREMENT NOT NULL, email VARCHAR(180) NOT NULL, role VARCHAR(30) NOT NULL, password VARCHAR(255) NOT NULL, email_auth_code VARCHAR(10) DEFAULT NULL, email_auth_code_expires_at DATETIME DEFAULT NULL, totp_secret VARCHAR(255) DEFAULT NULL, backup_codes JSON NOT NULL, trusted_version INT NOT NULL, UNIQUE INDEX UNIQ_8D93D649E7927C74 (email), PRIMARY KEY (id)) DEFAULT CHARACTER SET utf8mb4');
        $this->addSql('ALTER TABLE city ADD CONSTRAINT FK_2D5B02343DA5256D FOREIGN KEY (image_id) REFERENCES media (id) ON DELETE SET NULL');
        $this->addSql('ALTER TABLE city ADD CONSTRAINT FK_2D5B0234C45E96A8 FOREIGN KEY (share_image_id) REFERENCES media (id) ON DELETE SET NULL');
        $this->addSql('ALTER TABLE home_content ADD CONSTRAINT FK_4BE5FBF153A7A5A7 FOREIGN KEY (intro_image_id) REFERENCES media (id) ON DELETE SET NULL');
        $this->addSql('ALTER TABLE home_content ADD CONSTRAINT FK_4BE5FBF1FEAA7BA5 FOREIGN KEY (area_image_id) REFERENCES media (id) ON DELETE SET NULL');
        $this->addSql('ALTER TABLE home_content ADD CONSTRAINT FK_4BE5FBF1C45E96A8 FOREIGN KEY (share_image_id) REFERENCES media (id) ON DELETE SET NULL');
        $this->addSql('ALTER TABLE intervention ADD CONSTRAINT FK_D11814ABC2D9760 FOREIGN KEY (trade_id) REFERENCES trade (id) ON DELETE CASCADE');
        $this->addSql('ALTER TABLE page ADD CONSTRAINT FK_140AB6203DA5256D FOREIGN KEY (image_id) REFERENCES media (id) ON DELETE SET NULL');
        $this->addSql('ALTER TABLE page ADD CONSTRAINT FK_140AB620C45E96A8 FOREIGN KEY (share_image_id) REFERENCES media (id) ON DELETE SET NULL');
        $this->addSql('ALTER TABLE project ADD CONSTRAINT FK_2FB3D0EEC2D9760 FOREIGN KEY (trade_id) REFERENCES trade (id)');
        $this->addSql('ALTER TABLE project ADD CONSTRAINT FK_2FB3D0EE8BAC62AF FOREIGN KEY (city_id) REFERENCES city (id) ON DELETE SET NULL');
        $this->addSql('ALTER TABLE project ADD CONSTRAINT FK_2FB3D0EEC45E96A8 FOREIGN KEY (share_image_id) REFERENCES media (id) ON DELETE SET NULL');
        $this->addSql('ALTER TABLE project_photo ADD CONSTRAINT FK_7E28D86166D1F9C FOREIGN KEY (project_id) REFERENCES project (id) ON DELETE CASCADE');
        $this->addSql('ALTER TABLE project_photo ADD CONSTRAINT FK_7E28D86EA9FDD75 FOREIGN KEY (media_id) REFERENCES media (id) ON DELETE CASCADE');
        $this->addSql('ALTER TABLE reset_password_request ADD CONSTRAINT FK_7CE748AA76ED395 FOREIGN KEY (user_id) REFERENCES user (id) ON DELETE CASCADE');
        $this->addSql('ALTER TABLE trade ADD CONSTRAINT FK_7E1A43663DA5256D FOREIGN KEY (image_id) REFERENCES media (id) ON DELETE SET NULL');
        $this->addSql('ALTER TABLE trade ADD CONSTRAINT FK_7E1A4366C45E96A8 FOREIGN KEY (share_image_id) REFERENCES media (id) ON DELETE SET NULL');
        $this->addSql('ALTER TABLE trade_faq ADD CONSTRAINT FK_CE955190C2D9760 FOREIGN KEY (trade_id) REFERENCES trade (id) ON DELETE CASCADE');
        $this->addSql('ALTER TABLE trade_section ADD CONSTRAINT FK_DEF32219C2D9760 FOREIGN KEY (trade_id) REFERENCES trade (id) ON DELETE CASCADE');
        $this->addSql('ALTER TABLE trade_section ADD CONSTRAINT FK_DEF322193DA5256D FOREIGN KEY (image_id) REFERENCES media (id) ON DELETE SET NULL');
    }

    public function down(Schema $schema): void
    {
        // this down() migration is auto-generated, please modify it to your needs
        $this->addSql('ALTER TABLE city DROP FOREIGN KEY FK_2D5B02343DA5256D');
        $this->addSql('ALTER TABLE city DROP FOREIGN KEY FK_2D5B0234C45E96A8');
        $this->addSql('ALTER TABLE home_content DROP FOREIGN KEY FK_4BE5FBF153A7A5A7');
        $this->addSql('ALTER TABLE home_content DROP FOREIGN KEY FK_4BE5FBF1FEAA7BA5');
        $this->addSql('ALTER TABLE home_content DROP FOREIGN KEY FK_4BE5FBF1C45E96A8');
        $this->addSql('ALTER TABLE intervention DROP FOREIGN KEY FK_D11814ABC2D9760');
        $this->addSql('ALTER TABLE page DROP FOREIGN KEY FK_140AB6203DA5256D');
        $this->addSql('ALTER TABLE page DROP FOREIGN KEY FK_140AB620C45E96A8');
        $this->addSql('ALTER TABLE project DROP FOREIGN KEY FK_2FB3D0EEC2D9760');
        $this->addSql('ALTER TABLE project DROP FOREIGN KEY FK_2FB3D0EE8BAC62AF');
        $this->addSql('ALTER TABLE project DROP FOREIGN KEY FK_2FB3D0EEC45E96A8');
        $this->addSql('ALTER TABLE project_photo DROP FOREIGN KEY FK_7E28D86166D1F9C');
        $this->addSql('ALTER TABLE project_photo DROP FOREIGN KEY FK_7E28D86EA9FDD75');
        $this->addSql('ALTER TABLE reset_password_request DROP FOREIGN KEY FK_7CE748AA76ED395');
        $this->addSql('ALTER TABLE trade DROP FOREIGN KEY FK_7E1A43663DA5256D');
        $this->addSql('ALTER TABLE trade DROP FOREIGN KEY FK_7E1A4366C45E96A8');
        $this->addSql('ALTER TABLE trade_faq DROP FOREIGN KEY FK_CE955190C2D9760');
        $this->addSql('ALTER TABLE trade_section DROP FOREIGN KEY FK_DEF32219C2D9760');
        $this->addSql('ALTER TABLE trade_section DROP FOREIGN KEY FK_DEF322193DA5256D');
        $this->addSql('DROP TABLE business_info');
        $this->addSql('DROP TABLE city');
        $this->addSql('DROP TABLE content_revision');
        $this->addSql('DROP TABLE emergency_rate');
        $this->addSql('DROP TABLE home_content');
        $this->addSql('DROP TABLE intervention');
        $this->addSql('DROP TABLE media');
        $this->addSql('DROP TABLE page');
        $this->addSql('DROP TABLE project');
        $this->addSql('DROP TABLE project_photo');
        $this->addSql('DROP TABLE reset_password_request');
        $this->addSql('DROP TABLE review');
        $this->addSql('DROP TABLE site_settings');
        $this->addSql('DROP TABLE trade');
        $this->addSql('DROP TABLE trade_faq');
        $this->addSql('DROP TABLE trade_section');
        $this->addSql('DROP TABLE user');
    }
}
