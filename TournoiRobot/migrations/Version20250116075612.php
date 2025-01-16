<?php

declare(strict_types=1);

namespace DoctrineMigrations;

use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;

/**
 * Auto-generated Migration: Please modify to your needs!
 */
final class Version20250116075612 extends AbstractMigration
{
    public function getDescription(): string
    {
        return '';
    }

    public function up(Schema $schema): void
    {
        // this up() migration is auto-generated, please modify it to your needs
        $this->addSql('ALTER TABLE tournament_time_slot DROP FOREIGN KEY FK_D133815B33D1A3E7');
        $this->addSql('DROP TABLE tournament_time_slot');
        $this->addSql('ALTER TABLE encounter ADD is_knockout TINYINT(1) NOT NULL, ADD is_third_place TINYINT(1) NOT NULL');
        $this->addSql('ALTER TABLE knockout_tournament ADD tournament_id INT DEFAULT NULL');
        $this->addSql('ALTER TABLE knockout_tournament ADD CONSTRAINT FK_33FC1B9B33D1A3E7 FOREIGN KEY (tournament_id) REFERENCES tournament (id)');
        $this->addSql('CREATE INDEX IDX_33FC1B9B33D1A3E7 ON knockout_tournament (tournament_id)');
        $this->addSql('ALTER TABLE tournament DROP heure_debut, DROP heure_fin');
        $this->addSql('ALTER TABLE user CHANGE roles roles JSON NOT NULL');
        $this->addSql('ALTER TABLE messenger_messages CHANGE delivered_at delivered_at DATETIME DEFAULT NULL COMMENT \'(DC2Type:datetime_immutable)\'');
    }

    public function down(Schema $schema): void
    {
        // this down() migration is auto-generated, please modify it to your needs
        $this->addSql('CREATE TABLE tournament_time_slot (id INT AUTO_INCREMENT NOT NULL, tournament_id INT NOT NULL, period VARCHAR(20) CHARACTER SET utf8mb4 NOT NULL COLLATE `utf8mb4_unicode_ci`, date DATE NOT NULL, start_time TIME NOT NULL, end_time TIME NOT NULL, INDEX IDX_D133815B33D1A3E7 (tournament_id), PRIMARY KEY(id)) DEFAULT CHARACTER SET utf8mb4 COLLATE `utf8mb4_unicode_ci` ENGINE = InnoDB COMMENT = \'\' ');
        $this->addSql('ALTER TABLE tournament_time_slot ADD CONSTRAINT FK_D133815B33D1A3E7 FOREIGN KEY (tournament_id) REFERENCES tournament (id)');
        $this->addSql('ALTER TABLE encounter DROP is_knockout, DROP is_third_place');
        $this->addSql('ALTER TABLE `user` CHANGE roles roles LONGTEXT NOT NULL COLLATE `utf8mb4_bin`');
        $this->addSql('ALTER TABLE tournament ADD heure_debut TIME NOT NULL, ADD heure_fin TIME NOT NULL');
        $this->addSql('ALTER TABLE knockout_tournament DROP FOREIGN KEY FK_33FC1B9B33D1A3E7');
        $this->addSql('DROP INDEX IDX_33FC1B9B33D1A3E7 ON knockout_tournament');
        $this->addSql('ALTER TABLE knockout_tournament DROP tournament_id');
        $this->addSql('ALTER TABLE messenger_messages CHANGE delivered_at delivered_at DATETIME DEFAULT \'NULL\' COMMENT \'(DC2Type:datetime_immutable)\'');
    }
}
