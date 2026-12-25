<?php

declare(strict_types=1);

namespace DoctrineMigrations;

use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;

/**
 * Auto-generated Migration: Please modify to your needs!
 */
final class Version20261225221210 extends AbstractMigration
{
    private const SECTIONS = [
        [1, 'Reconnaître les signes de panne', '<ul><li><strong>Plus d’eau chaude :</strong> le disjoncteur a sauté, ou le thermostat ou la résistance ne fonctionne plus.</li><li><strong>Eau tiède :</strong> le tartre, un thermostat fatigué ou un mitigeur défectueux sont souvent en cause.</li><li><strong>Eau brûlante :</strong> le réglage est trop haut ou le thermostat est à changer. Faites vérifier l’appareil sans attendre.</li><li><strong>Bruits pendant la chauffe :</strong> un léger bouillonnement est normal, le tartre l’amplifie. Des claquements répétés peuvent signaler une pression trop forte.</li><li><strong>Grésillement :</strong> coupez le disjoncteur du chauffe-eau et appelez-nous, une connexion électrique peut être en cause.</li></ul>'],
        [3, 'Quelle capacité pour votre foyer ?', '<p>Voici des repères de fabricant pour un ballon électrique :</p><ul><li><strong>1 personne :</strong> 50 à 100 litres</li><li><strong>2 personnes :</strong> 100 à 150 litres</li><li><strong>3 personnes :</strong> 100 à 200 litres</li><li><strong>4 personnes :</strong> 150 à 250 litres</li><li><strong>5 personnes :</strong> 200 à 300 litres</li></ul><p>Une baignoire ou des douches longues font pencher vers le haut de la fourchette. Nous choisissons avec vous selon vos habitudes et la place disponible.</p>'],
        [4, 'Faire durer votre ballon', '<p>Un ballon électrique dure environ dix ans en moyenne, selon l’eau et l’entretien. Trois gestes l’aident à tenir :</p><ul><li>manœuvrez le groupe de sécurité une fois par mois, pour éviter qu’il se bloque ;</li><li>réglez la température autour de 55 °C : plus bas que 50 °C, des bactéries peuvent se développer ; plus haut que 60 °C, le tartre et la consommation augmentent ;</li><li>faites contrôler et détartrer la cuve tous les deux à trois ans.</li></ul>'],
    ];

    public function getDescription(): string
    {
        return '';
    }

    public function up(Schema $schema): void
    {
        // this up() migration is auto-generated, please modify it to your needs
        $this->addSql('CREATE TABLE daily_count (id INT AUTO_INCREMENT NOT NULL, day DATE NOT NULL, event VARCHAR(20) NOT NULL, path VARCHAR(190) NOT NULL, total INT NOT NULL, UNIQUE INDEX UNIQ_5F825B6E5A029903BAE0AA7B548B0F (day, event, path), PRIMARY KEY (id)) DEFAULT CHARACTER SET utf8mb4');

        // Page Chauffe-eau étoffée, seulement si elle existe déjà ; une base neuve reçoit data/contenu/site.yaml.
        $trade = $this->connection->fetchOne("SELECT id FROM trade WHERE slug = 'chauffe-eau'");
        if (false !== $trade) {
            $this->addSql("UPDATE trade_section SET position = 2 WHERE trade_id = :trade AND spot = 'tank'", ['trade' => $trade]);
            foreach (self::SECTIONS as [$position, $title, $body]) {
                $this->addSql('INSERT INTO trade_section (trade_id, title, body, position) VALUES (:trade, :title, :body, :position)', ['trade' => $trade, 'title' => $title, 'body' => $body, 'position' => $position]);
            }
        }
    }

    public function down(Schema $schema): void
    {
        // this down() migration is auto-generated, please modify it to your needs
        $this->addSql('DROP TABLE daily_count');
    }
}
