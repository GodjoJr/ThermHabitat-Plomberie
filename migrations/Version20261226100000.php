<?php

declare(strict_types=1);

namespace DoctrineMigrations;

use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;

/** Textes enrichis pour le référencement. Un texte déjà modifié au back-office n'est jamais remplacé. */
final class Version20261226100000 extends AbstractMigration
{
    /** Adresse du métier, titre et texte de la partie ajoutée */
    private const SECTIONS = [
        ['depannage-plomberie', 'Repérer une fuite cachée', '<p>Une facture d’eau qui grimpe, une tache d’humidité ou un bruit d’eau la nuit peuvent trahir une fuite que l’on ne voit pas. Un test simple aide à le vérifier :</p><ol><li>fermez tous les robinets et arrêtez les appareils qui utilisent de l’eau ;</li><li>notez les chiffres du compteur ;</li><li>attendez une à deux heures sans utiliser d’eau, puis comparez.</li></ol><p>Si les chiffres ont changé, de l’eau s’échappe quelque part. Vérifiez d’abord la chasse d’eau, souvent en cause, puis contactez-nous. En cas de dégâts, prenez des photos et prévenez votre assureur dans les cinq jours ouvrés.</p>'],
        ['salle-de-bain', 'Une douche de plain-pied est-elle possible chez vous ?', '<p>Entrer dans la douche sans marche demande de la place sous le receveur. Avant de vous répondre, nous regardons :</p><ul><li><strong>le sol :</strong> il faut assez d’épaisseur pour loger l’évacuation ;</li><li><strong>la pente :</strong> l’eau doit s’écouler seule vers la canalisation ;</li><li><strong>l’étanchéité :</strong> elle protège le sol, les murs et vos voisins du dessous.</li></ul><p>Quand le sol ne le permet pas, un receveur extra-plat réduit la marche à quelques centimètres.</p>'],
        ['chauffage', 'Purger un radiateur en quatre étapes', '<ol><li>Arrêtez le chauffage et laissez les radiateurs refroidir.</li><li>Placez un récipient sous la vis de purge et ouvrez-la doucement avec une clé adaptée.</li><li>Laissez l’air sortir, puis refermez dès que l’eau coule de façon régulière.</li><li>Contrôlez la pression de la chaudière. À froid, elle se situe en général entre 1 et 1,5 bar.</li></ol><p>Si l’air revient souvent ou si la pression baisse, le circuit peut fuir. Une vérification s’impose.</p>'],
    ];

    /** Page, ancien titre, nouveau titre, passage remplacé, nouveau passage, texte ajouté */
    private const PAGES = [
        ['estimate', 'Estimez le prix de votre intervention', 'Estimez le prix de votre intervention de plomberie à Clermont-Ferrand', '', '', '<h2>Comment se compose le prix d’un plombier ?</h2><ul><li><strong>La main-d’œuvre :</strong> le temps passé chez vous, selon la difficulté et l’accès.</li><li><strong>Le déplacement :</strong> il dépend de votre commune.</li><li><strong>Le matériel :</strong> pièces, robinetterie ou appareil, selon la gamme choisie.</li><li><strong>La TVA :</strong> elle est en général de 10 % pour des travaux dans un logement terminé depuis plus de deux ans.</li></ul><h2>Comparer deux devis de plomberie</h2><p>Regardez d’abord si les devis décrivent les mêmes travaux et le même matériel. Vérifiez ensuite ce qui est compris : déplacement, dépose de l’ancien appareil, évacuation, remise en service. Un prix plus bas cache parfois une ligne manquante. Pensez aussi à demander l’attestation d’assurance décennale.</p>'],
        ['area', 'Votre plombier dans le Puy-de-Dôme', 'Votre plombier dans le Puy-de-Dôme', '<p>Chamalières, Royat, Ceyrat, Beaumont, Romagnat, Aubière, Cournon-d’Auvergne, Lempdes, Gerzat et Pont-du-Château.</p>', '<p>Nous nous déplaçons dans tous les quartiers de Clermont-Ferrand et dans les communes voisines :</p><ul><li><strong>à l’ouest :</strong> Chamalières, Royat, Durtol et Ceyrat ;</li><li><strong>au sud :</strong> Beaumont, Aubière, Romagnat et Pérignat-lès-Sarliève ;</li><li><strong>à l’est :</strong> Cournon-d’Auvergne, Le Cendre, Lempdes et Pont-du-Château ;</li><li><strong>au nord :</strong> Cébazat, Gerzat et Blanzat.</li></ul>', '<h2>Combien coûte le déplacement ?</h2><p>Il dépend de la distance et du type d’intervention. Pour un gros chantier, comme une salle de bain ou un chauffe-eau, il est précisé dans le devis. Pour un petit dépannage, demandez-le avant de nous faire venir : vous saurez si l’intervention en vaut la peine.</p>'],
        ['contact', 'Contactez ThermHabitat Plomberie', 'Contactez votre plombier à Clermont-Ferrand', '', '', '<h2>Ce qui nous aide à vous répondre</h2><ul><li><strong>Pour une fuite :</strong> d’où vient l’eau, et si la coupure générale l’arrête.</li><li><strong>Pour un chauffe-eau :</strong> sa capacité, son âge et l’endroit où il se trouve. Une photo de l’étiquette suffit souvent.</li><li><strong>Pour une salle de bain :</strong> les dimensions de la pièce, quelques photos et ce que vous voulez changer.</li><li><strong>Pour le chauffage :</strong> l’énergie utilisée et les radiateurs concernés.</li></ul><p>Précisez aussi votre commune, l’étage et les contraintes de stationnement.</p>'],
    ];

    public function up(Schema $schema): void
    {
        foreach (self::SECTIONS as [$slug, $title, $body]) {
            $this->addSql('INSERT INTO trade_section (trade_id, title, body, position) SELECT t.id, :title, :body, (SELECT COALESCE(MAX(s.position), 0) + 1 FROM trade_section s WHERE s.trade_id = t.id) FROM trade t WHERE t.slug = :slug', ['title' => $title, 'body' => $body, 'slug' => $slug]);
        }
        foreach (self::PAGES as [$key, $oldTitle, $title, $old, $new, $added]) {
            $this->addSql('UPDATE page SET title = :title WHERE page_key = :key AND title = :old', ['title' => $title, 'key' => $key, 'old' => $oldTitle]);
            if ('' !== $old) {
                $this->addSql('UPDATE page SET body = REPLACE(body, :old, :new) WHERE page_key = :key', ['old' => $old, 'new' => $new, 'key' => $key]);
            }
            $this->addSql("UPDATE page SET body = CONCAT(COALESCE(body, ''), :added) WHERE page_key = :key", ['added' => $added, 'key' => $key]);
        }
        $this->addSql("UPDATE presentation SET title = 'Qui est votre plombier à Clermont-Ferrand ?' WHERE title = 'Votre plombier à Clermont-Ferrand et alentours'");
    }

    public function down(Schema $schema): void
    {
        $this->throwIrreversibleMigrationException('Les textes se restaurent depuis « Versions précédentes ».');
    }
}
