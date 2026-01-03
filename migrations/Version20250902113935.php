<?php

declare(strict_types=1);

namespace DoctrineMigrations;

use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;

/**
 * Auto-generated Migration: Please modify to your needs!
 */
final class Version20250902113935 extends AbstractMigration
{
    public function getDescription(): string
    {
        return '';
    }

    public function up(Schema $schema): void
    {
        // this up() migration is auto-generated, please modify it to your needs
        $this->addSql('CREATE TABLE adresse (id INT AUTO_INCREMENT NOT NULL, personne_id INT NOT NULL, nom_complet VARCHAR(255) NOT NULL, telephone VARCHAR(20) DEFAULT NULL, adresse_ligne1 LONGTEXT NOT NULL, adresse_ligne2 LONGTEXT DEFAULT NULL, ville VARCHAR(255) NOT NULL, code_postal VARCHAR(20) DEFAULT NULL, gouvernorat VARCHAR(255) DEFAULT NULL, pays VARCHAR(100) NOT NULL, est_principale TINYINT(1) NOT NULL, created_at DATETIME NOT NULL, updated_at DATETIME NOT NULL, INDEX IDX_C35F0816A21BD112 (personne_id), PRIMARY KEY(id)) DEFAULT CHARACTER SET utf8mb4 COLLATE `utf8mb4_unicode_ci` ENGINE = InnoDB');
        $this->addSql('CREATE TABLE avis_produit (id INT AUTO_INCREMENT NOT NULL, personne_id INT NOT NULL, article_id INT NOT NULL, note INT NOT NULL, commentaire LONGTEXT DEFAULT NULL, created_at DATETIME NOT NULL, statut VARCHAR(20) NOT NULL, verified_purchase TINYINT(1) NOT NULL, INDEX IDX_2A67C21A21BD112 (personne_id), INDEX IDX_2A67C217294869C (article_id), PRIMARY KEY(id)) DEFAULT CHARACTER SET utf8mb4 COLLATE `utf8mb4_unicode_ci` ENGINE = InnoDB');
        $this->addSql('CREATE TABLE blog_article (id INT AUTO_INCREMENT NOT NULL, blog_categorie_id INT NOT NULL, titre VARCHAR(255) NOT NULL, slug VARCHAR(255) NOT NULL, accroche LONGTEXT DEFAULT NULL, contenu LONGTEXT NOT NULL, image VARCHAR(255) DEFAULT NULL, publie_at DATETIME DEFAULT NULL, created_at DATETIME NOT NULL, updated_at DATETIME NOT NULL, UNIQUE INDEX UNIQ_EECCB3E5989D9B62 (slug), INDEX IDX_EECCB3E5E62908AA (blog_categorie_id), PRIMARY KEY(id)) DEFAULT CHARACTER SET utf8mb4 COLLATE `utf8mb4_unicode_ci` ENGINE = InnoDB');
        $this->addSql('CREATE TABLE blog_categorie (id INT AUTO_INCREMENT NOT NULL, nom VARCHAR(255) NOT NULL, slug VARCHAR(255) NOT NULL, created_at DATETIME NOT NULL, updated_at DATETIME NOT NULL, UNIQUE INDEX UNIQ_EC033E7B989D9B62 (slug), PRIMARY KEY(id)) DEFAULT CHARACTER SET utf8mb4 COLLATE `utf8mb4_unicode_ci` ENGINE = InnoDB');
        $this->addSql('CREATE TABLE image_article (id INT AUTO_INCREMENT NOT NULL, article_detail_id INT NOT NULL, url VARCHAR(255) NOT NULL, position INT DEFAULT NULL, created_at DATETIME NOT NULL, updated_at DATETIME NOT NULL, INDEX IDX_972A59BA2E5539F (article_detail_id), PRIMARY KEY(id)) DEFAULT CHARACTER SET utf8mb4 COLLATE `utf8mb4_unicode_ci` ENGINE = InnoDB');
        $this->addSql('CREATE TABLE paiement (id INT AUTO_INCREMENT NOT NULL, commande_id INT NOT NULL, methode VARCHAR(20) NOT NULL, reference_transaction VARCHAR(255) DEFAULT NULL, montant NUMERIC(10, 2) NOT NULL, devise VARCHAR(10) NOT NULL, statut VARCHAR(20) NOT NULL, date_paiement DATETIME NOT NULL, created_at DATETIME NOT NULL, updated_at DATETIME NOT NULL, INDEX IDX_B1DC7A1E82EA2E54 (commande_id), PRIMARY KEY(id)) DEFAULT CHARACTER SET utf8mb4 COLLATE `utf8mb4_unicode_ci` ENGINE = InnoDB');
        $this->addSql('CREATE TABLE retour_produit (id INT AUTO_INCREMENT NOT NULL, commande_detail_id INT NOT NULL, raison LONGTEXT NOT NULL, statut VARCHAR(20) NOT NULL, date_demande DATETIME NOT NULL, date_traitement DATETIME DEFAULT NULL, montant_rembourse NUMERIC(10, 2) DEFAULT NULL, created_at DATETIME NOT NULL, updated_at DATETIME NOT NULL, INDEX IDX_DBFCC8ABC8DC59F9 (commande_detail_id), PRIMARY KEY(id)) DEFAULT CHARACTER SET utf8mb4 COLLATE `utf8mb4_unicode_ci` ENGINE = InnoDB');
        $this->addSql('ALTER TABLE adresse ADD CONSTRAINT FK_C35F0816A21BD112 FOREIGN KEY (personne_id) REFERENCES personne (id) ON DELETE RESTRICT');
        $this->addSql('ALTER TABLE avis_produit ADD CONSTRAINT FK_2A67C21A21BD112 FOREIGN KEY (personne_id) REFERENCES personne (id) ON DELETE RESTRICT');
        $this->addSql('ALTER TABLE avis_produit ADD CONSTRAINT FK_2A67C217294869C FOREIGN KEY (article_id) REFERENCES article (id) ON DELETE RESTRICT');
        $this->addSql('ALTER TABLE blog_article ADD CONSTRAINT FK_EECCB3E5E62908AA FOREIGN KEY (blog_categorie_id) REFERENCES blog_categorie (id) ON DELETE RESTRICT');
        $this->addSql('ALTER TABLE image_article ADD CONSTRAINT FK_972A59BA2E5539F FOREIGN KEY (article_detail_id) REFERENCES article_detail (id) ON DELETE CASCADE');
        $this->addSql('ALTER TABLE paiement ADD CONSTRAINT FK_B1DC7A1E82EA2E54 FOREIGN KEY (commande_id) REFERENCES `order` (id) ON DELETE CASCADE');
        $this->addSql('ALTER TABLE retour_produit ADD CONSTRAINT FK_DBFCC8ABC8DC59F9 FOREIGN KEY (commande_detail_id) REFERENCES order_items (id) ON DELETE CASCADE');
        $this->addSql('DROP TABLE category_blog');
        $this->addSql('DROP TABLE article_avis');
        $this->addSql('DROP TABLE article_blog');
        $this->addSql('DROP TABLE article_image');
        $this->addSql('DROP TABLE personne_adresse');
        $this->addSql('ALTER TABLE article_detail DROP image');
        $this->addSql('ALTER TABLE contact_message ADD nom VARCHAR(255) NOT NULL, ADD email VARCHAR(255) NOT NULL, ADD sujet VARCHAR(255) DEFAULT NULL, ADD message LONGTEXT NOT NULL, ADD statut VARCHAR(20) NOT NULL, ADD created_at DATETIME NOT NULL');
        $this->addSql('ALTER TABLE coupon ADD code VARCHAR(50) NOT NULL, ADD description LONGTEXT DEFAULT NULL, ADD remise_percent NUMERIC(5, 2) DEFAULT NULL, ADD remise_fix NUMERIC(10, 2) DEFAULT NULL, ADD plafond_utilisation INT DEFAULT NULL, ADD debut_at DATETIME NOT NULL, ADD fin_at DATETIME NOT NULL, ADD conditions_json JSON DEFAULT NULL, ADD created_at DATETIME NOT NULL, ADD updated_at DATETIME NOT NULL');
        $this->addSql('CREATE UNIQUE INDEX UNIQ_64BF3F0277153098 ON coupon (code)');
        $this->addSql('ALTER TABLE faq ADD question LONGTEXT NOT NULL, ADD reponse LONGTEXT NOT NULL, ADD categorie VARCHAR(255) DEFAULT NULL, ADD ordre_affichage INT NOT NULL, ADD actif TINYINT(1) NOT NULL, ADD created_at DATETIME NOT NULL, ADD updated_at DATETIME NOT NULL');
        $this->addSql('ALTER TABLE newsletter_abonne ADD email VARCHAR(255) NOT NULL, ADD nom VARCHAR(255) DEFAULT NULL, ADD date_abonnement DATETIME NOT NULL, ADD actif TINYINT(1) NOT NULL');
        $this->addSql('CREATE UNIQUE INDEX UNIQ_CC68D0B9E7927C74 ON newsletter_abonne (email)');
        $this->addSql('ALTER TABLE `order` ADD personne_id INT NOT NULL, ADD date_commande DATETIME NOT NULL, ADD statut VARCHAR(20) NOT NULL, ADD montant_total NUMERIC(10, 2) NOT NULL, ADD methode_paiement VARCHAR(20) NOT NULL, ADD adresse_livraison LONGTEXT NOT NULL, ADD frais_livraison NUMERIC(10, 2) DEFAULT NULL, ADD points_gagnes INT NOT NULL, ADD points_utilises INT NOT NULL, ADD credit_utilise NUMERIC(10, 2) NOT NULL, ADD created_at DATETIME NOT NULL, ADD updated_at DATETIME NOT NULL');
        $this->addSql('ALTER TABLE `order` ADD CONSTRAINT FK_F5299398A21BD112 FOREIGN KEY (personne_id) REFERENCES personne (id) ON DELETE RESTRICT');
        $this->addSql('CREATE INDEX IDX_F5299398A21BD112 ON `order` (personne_id)');
        $this->addSql('ALTER TABLE order_items ADD commande_id INT NOT NULL, ADD article_detail_id INT NOT NULL, ADD quantite INT NOT NULL, ADD prix_unitaire NUMERIC(10, 2) NOT NULL, ADD remise_unit NUMERIC(10, 2) DEFAULT NULL, ADD created_at DATETIME NOT NULL, ADD updated_at DATETIME NOT NULL');
        $this->addSql('ALTER TABLE order_items ADD CONSTRAINT FK_62809DB082EA2E54 FOREIGN KEY (commande_id) REFERENCES `order` (id) ON DELETE RESTRICT');
        $this->addSql('ALTER TABLE order_items ADD CONSTRAINT FK_62809DB02E5539F FOREIGN KEY (article_detail_id) REFERENCES article_detail (id) ON DELETE RESTRICT');
        $this->addSql('CREATE INDEX IDX_62809DB082EA2E54 ON order_items (commande_id)');
        $this->addSql('CREATE INDEX IDX_62809DB02E5539F ON order_items (article_detail_id)');
        $this->addSql('ALTER TABLE promo_campagne ADD type VARCHAR(50) NOT NULL, ADD titre VARCHAR(255) NOT NULL, ADD description LONGTEXT DEFAULT NULL, ADD actif TINYINT(1) NOT NULL, ADD debut_at DATETIME NOT NULL, ADD fin_at DATETIME NOT NULL, ADD heure_debut TIME DEFAULT NULL, ADD heure_fin TIME DEFAULT NULL, ADD created_at DATETIME NOT NULL, ADD updated_at DATETIME NOT NULL');
        $this->addSql('ALTER TABLE promo_campagne_article_detail ADD promo_campagne_id INT NOT NULL, ADD article_detail_id INT NOT NULL, ADD remise_percent NUMERIC(5, 2) DEFAULT NULL, ADD prix_promo NUMERIC(10, 2) DEFAULT NULL, ADD stock_alloue INT DEFAULT NULL, ADD created_at DATETIME NOT NULL, ADD updated_at DATETIME NOT NULL');
        $this->addSql('ALTER TABLE promo_campagne_article_detail ADD CONSTRAINT FK_4441E32BC2C5D836 FOREIGN KEY (promo_campagne_id) REFERENCES promo_campagne (id) ON DELETE RESTRICT');
        $this->addSql('ALTER TABLE promo_campagne_article_detail ADD CONSTRAINT FK_4441E32B2E5539F FOREIGN KEY (article_detail_id) REFERENCES article_detail (id) ON DELETE RESTRICT');
        $this->addSql('CREATE INDEX IDX_4441E32BC2C5D836 ON promo_campagne_article_detail (promo_campagne_id)');
        $this->addSql('CREATE INDEX IDX_4441E32B2E5539F ON promo_campagne_article_detail (article_detail_id)');
    }

    public function down(Schema $schema): void
    {
        // this down() migration is auto-generated, please modify it to your needs
        $this->addSql('CREATE TABLE category_blog (id INT AUTO_INCREMENT NOT NULL, PRIMARY KEY(id)) DEFAULT CHARACTER SET utf8mb4 COLLATE `utf8mb4_unicode_ci` ENGINE = InnoDB COMMENT = \'\' ');
        $this->addSql('CREATE TABLE article_avis (id INT AUTO_INCREMENT NOT NULL, PRIMARY KEY(id)) DEFAULT CHARACTER SET utf8mb4 COLLATE `utf8mb4_unicode_ci` ENGINE = InnoDB COMMENT = \'\' ');
        $this->addSql('CREATE TABLE article_blog (id INT AUTO_INCREMENT NOT NULL, PRIMARY KEY(id)) DEFAULT CHARACTER SET utf8mb4 COLLATE `utf8mb4_unicode_ci` ENGINE = InnoDB COMMENT = \'\' ');
        $this->addSql('CREATE TABLE article_image (id INT AUTO_INCREMENT NOT NULL, PRIMARY KEY(id)) DEFAULT CHARACTER SET utf8mb4 COLLATE `utf8mb4_unicode_ci` ENGINE = InnoDB COMMENT = \'\' ');
        $this->addSql('CREATE TABLE personne_adresse (id INT AUTO_INCREMENT NOT NULL, PRIMARY KEY(id)) DEFAULT CHARACTER SET utf8mb4 COLLATE `utf8mb4_unicode_ci` ENGINE = InnoDB COMMENT = \'\' ');
        $this->addSql('ALTER TABLE adresse DROP FOREIGN KEY FK_C35F0816A21BD112');
        $this->addSql('ALTER TABLE avis_produit DROP FOREIGN KEY FK_2A67C21A21BD112');
        $this->addSql('ALTER TABLE avis_produit DROP FOREIGN KEY FK_2A67C217294869C');
        $this->addSql('ALTER TABLE blog_article DROP FOREIGN KEY FK_EECCB3E5E62908AA');
        $this->addSql('ALTER TABLE image_article DROP FOREIGN KEY FK_972A59BA2E5539F');
        $this->addSql('ALTER TABLE paiement DROP FOREIGN KEY FK_B1DC7A1E82EA2E54');
        $this->addSql('ALTER TABLE retour_produit DROP FOREIGN KEY FK_DBFCC8ABC8DC59F9');
        $this->addSql('DROP TABLE adresse');
        $this->addSql('DROP TABLE avis_produit');
        $this->addSql('DROP TABLE blog_article');
        $this->addSql('DROP TABLE blog_categorie');
        $this->addSql('DROP TABLE image_article');
        $this->addSql('DROP TABLE paiement');
        $this->addSql('DROP TABLE retour_produit');
        $this->addSql('ALTER TABLE promo_campagne DROP type, DROP titre, DROP description, DROP actif, DROP debut_at, DROP fin_at, DROP heure_debut, DROP heure_fin, DROP created_at, DROP updated_at');
        $this->addSql('ALTER TABLE faq DROP question, DROP reponse, DROP categorie, DROP ordre_affichage, DROP actif, DROP created_at, DROP updated_at');
        $this->addSql('ALTER TABLE `order` DROP FOREIGN KEY FK_F5299398A21BD112');
        $this->addSql('DROP INDEX IDX_F5299398A21BD112 ON `order`');
        $this->addSql('ALTER TABLE `order` DROP personne_id, DROP date_commande, DROP statut, DROP montant_total, DROP methode_paiement, DROP adresse_livraison, DROP frais_livraison, DROP points_gagnes, DROP points_utilises, DROP credit_utilise, DROP created_at, DROP updated_at');
        $this->addSql('ALTER TABLE order_items DROP FOREIGN KEY FK_62809DB082EA2E54');
        $this->addSql('ALTER TABLE order_items DROP FOREIGN KEY FK_62809DB02E5539F');
        $this->addSql('DROP INDEX IDX_62809DB082EA2E54 ON order_items');
        $this->addSql('DROP INDEX IDX_62809DB02E5539F ON order_items');
        $this->addSql('ALTER TABLE order_items DROP commande_id, DROP article_detail_id, DROP quantite, DROP prix_unitaire, DROP remise_unit, DROP created_at, DROP updated_at');
        $this->addSql('ALTER TABLE contact_message DROP nom, DROP email, DROP sujet, DROP message, DROP statut, DROP created_at');
        $this->addSql('DROP INDEX UNIQ_CC68D0B9E7927C74 ON newsletter_abonne');
        $this->addSql('ALTER TABLE newsletter_abonne DROP email, DROP nom, DROP date_abonnement, DROP actif');
        $this->addSql('ALTER TABLE article_detail ADD image VARCHAR(255) DEFAULT NULL');
        $this->addSql('DROP INDEX UNIQ_64BF3F0277153098 ON coupon');
        $this->addSql('ALTER TABLE coupon DROP code, DROP description, DROP remise_percent, DROP remise_fix, DROP plafond_utilisation, DROP debut_at, DROP fin_at, DROP conditions_json, DROP created_at, DROP updated_at');
        $this->addSql('ALTER TABLE promo_campagne_article_detail DROP FOREIGN KEY FK_4441E32BC2C5D836');
        $this->addSql('ALTER TABLE promo_campagne_article_detail DROP FOREIGN KEY FK_4441E32B2E5539F');
        $this->addSql('DROP INDEX IDX_4441E32BC2C5D836 ON promo_campagne_article_detail');
        $this->addSql('DROP INDEX IDX_4441E32B2E5539F ON promo_campagne_article_detail');
        $this->addSql('ALTER TABLE promo_campagne_article_detail DROP promo_campagne_id, DROP article_detail_id, DROP remise_percent, DROP prix_promo, DROP stock_alloue, DROP created_at, DROP updated_at');
    }
}
