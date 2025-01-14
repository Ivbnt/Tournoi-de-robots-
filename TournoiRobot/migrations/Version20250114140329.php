<?php

declare(strict_types=1);

namespace DoctrineMigrations;

use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;

/**
 * Auto-generated Migration: Please modify to your needs!
 */
final class Version20250114140329 extends AbstractMigration
{
    public function getDescription(): string
    {
        return '';
    }

    public function up(Schema $schema): void
    {
        // this up() migration is auto-generated, please modify it to your needs
        $this->addSql('ALTER TABLE encounter ADD is_knockout TINYINT(1) NOT NULL, DROP is_forfeit_blue, DROP is_forfeit_green');
        $this->addSql('ALTER TABLE knockout_tournament ADD tournament_id INT DEFAULT NULL');
        $this->addSql('ALTER TABLE knockout_tournament ADD CONSTRAINT FK_33FC1B9B33D1A3E7 FOREIGN KEY (tournament_id) REFERENCES tournament (id)');
        $this->addSql('CREATE INDEX IDX_33FC1B9B33D1A3E7 ON knockout_tournament (tournament_id)');
        $this->addSql('ALTER TABLE tournament DROP description');
        $this->addSql('ALTER TABLE user CHANGE roles roles LONGTEXT NOT NULL COMMENT \'(DC2Type:json)\'');
    }

    public function down(Schema $schema): void
    {
        // this down() migration is auto-generated, please modify it to your needs
        $this->addSql('ALTER TABLE encounter ADD is_forfeit_blue TINYINT(1) DEFAULT NULL, ADD is_forfeit_green TINYINT(1) DEFAULT NULL, DROP is_knockout');
        $this->addSql('ALTER TABLE user CHANGE roles roles LONGTEXT NOT NULL COLLATE `utf8mb4_bin`');
        $this->addSql('ALTER TABLE tournament ADD description VARCHAR(255) NOT NULL');
        $this->addSql('ALTER TABLE knockout_tournament DROP FOREIGN KEY FK_33FC1B9B33D1A3E7');
        $this->addSql('DROP INDEX IDX_33FC1B9B33D1A3E7 ON knockout_tournament');
        $this->addSql('ALTER TABLE knockout_tournament DROP tournament_id');
    }
}
