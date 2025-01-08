<?php

declare(strict_types=1);

namespace DoctrineMigrations;

use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;

/**
 * Auto-generated Migration: Please modify to your needs!
 */
final class Version20250107142116 extends AbstractMigration
{
    public function getDescription(): string
    {
        return '';
    }

    public function up(Schema $schema): void
    {
        // this up() migration is auto-generated, please modify it to your needs
        $this->addSql('CREATE TABLE encounter (id INT AUTO_INCREMENT NOT NULL, green_team_id INT DEFAULT NULL, blue_team_id INT DEFAULT NULL, tournament_id INT DEFAULT NULL, state VARCHAR(255) NOT NULL, score_green INT DEFAULT NULL, score_blue INT DEFAULT NULL, UNIQUE INDEX UNIQ_69D229CAE6FCC2D (green_team_id), UNIQUE INDEX UNIQ_69D229CADBE05C8A (blue_team_id), INDEX IDX_69D229CA33D1A3E7 (tournament_id), PRIMARY KEY(id)) DEFAULT CHARACTER SET utf8mb4 COLLATE `utf8mb4_unicode_ci` ENGINE = InnoDB');
        $this->addSql('CREATE TABLE tournament (id INT AUTO_INCREMENT NOT NULL, tournament_creator_id INT DEFAULT NULL, tournament_name VARCHAR(255) NOT NULL, start_date DATE NOT NULL, end_date DATE NOT NULL, place VARCHAR(255) NOT NULL, UNIQUE INDEX UNIQ_BD5FB8D9B42AEFC (tournament_creator_id), PRIMARY KEY(id)) DEFAULT CHARACTER SET utf8mb4 COLLATE `utf8mb4_unicode_ci` ENGINE = InnoDB');
        $this->addSql('ALTER TABLE encounter ADD CONSTRAINT FK_69D229CAE6FCC2D FOREIGN KEY (green_team_id) REFERENCES team (id)');
        $this->addSql('ALTER TABLE encounter ADD CONSTRAINT FK_69D229CADBE05C8A FOREIGN KEY (blue_team_id) REFERENCES team (id)');
        $this->addSql('ALTER TABLE encounter ADD CONSTRAINT FK_69D229CA33D1A3E7 FOREIGN KEY (tournament_id) REFERENCES tournament (id)');
        $this->addSql('ALTER TABLE tournament ADD CONSTRAINT FK_BD5FB8D9B42AEFC FOREIGN KEY (tournament_creator_id) REFERENCES user (id)');
        $this->addSql('ALTER TABLE user DROP nom_user, DROP prenom_user');
    }

    public function down(Schema $schema): void
    {
        // this down() migration is auto-generated, please modify it to your needs
        $this->addSql('ALTER TABLE encounter DROP FOREIGN KEY FK_69D229CAE6FCC2D');
        $this->addSql('ALTER TABLE encounter DROP FOREIGN KEY FK_69D229CADBE05C8A');
        $this->addSql('ALTER TABLE encounter DROP FOREIGN KEY FK_69D229CA33D1A3E7');
        $this->addSql('ALTER TABLE tournament DROP FOREIGN KEY FK_BD5FB8D9B42AEFC');
        $this->addSql('DROP TABLE encounter');
        $this->addSql('DROP TABLE tournament');
        $this->addSql('ALTER TABLE user ADD nom_user VARCHAR(255) NOT NULL, ADD prenom_user VARCHAR(255) NOT NULL');
    }
}
