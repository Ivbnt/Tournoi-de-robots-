<?php

declare(strict_types=1);

namespace DoctrineMigrations;

use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;

/**
 * Auto-generated Migration: Please modify to your needs!
 */
final class Version20250110154843 extends AbstractMigration
{
    public function getDescription(): string
    {
        return '';
    }

    public function up(Schema $schema): void
    {
        // this up() migration is auto-generated, please modify it to your needs
        $this->addSql('ALTER TABLE team_member DROP FOREIGN KEY FK_6FFBDA1296CD8AE');
        $this->addSql('ALTER TABLE team_member DROP FOREIGN KEY FK_6FFBDA17597D3FE');
        $this->addSql('DROP TABLE team_member');
        $this->addSql('ALTER TABLE team ADD tournament_id INT DEFAULT NULL, ADD status VARCHAR(255) NOT NULL, ADD total_point INT NOT NULL');
        $this->addSql('ALTER TABLE team ADD CONSTRAINT FK_C4E0A61F33D1A3E7 FOREIGN KEY (tournament_id) REFERENCES tournament (id)');
        $this->addSql('CREATE INDEX IDX_C4E0A61F33D1A3E7 ON team (tournament_id)');
        $this->addSql('ALTER TABLE tournament DROP FOREIGN KEY FK_BD5FB8D9B42AEFC');
        $this->addSql('DROP INDEX UNIQ_BD5FB8D9B42AEFC ON tournament');
        $this->addSql('ALTER TABLE tournament CHANGE tournament_creator_id tournament_creator_id_id INT DEFAULT NULL');
        $this->addSql('ALTER TABLE tournament ADD CONSTRAINT FK_BD5FB8D972C9FE54 FOREIGN KEY (tournament_creator_id_id) REFERENCES user (id)');
        $this->addSql('CREATE INDEX IDX_BD5FB8D972C9FE54 ON tournament (tournament_creator_id_id)');
    }

    public function down(Schema $schema): void
    {
        // this down() migration is auto-generated, please modify it to your needs
        $this->addSql('CREATE TABLE team_member (team_id INT NOT NULL, member_id INT NOT NULL, INDEX IDX_6FFBDA1296CD8AE (team_id), INDEX IDX_6FFBDA17597D3FE (member_id), PRIMARY KEY(team_id, member_id)) DEFAULT CHARACTER SET utf8mb4 COLLATE `utf8mb4_unicode_ci` ENGINE = InnoDB COMMENT = \'\' ');
        $this->addSql('ALTER TABLE team_member ADD CONSTRAINT FK_6FFBDA1296CD8AE FOREIGN KEY (team_id) REFERENCES team (id) ON DELETE CASCADE');
        $this->addSql('ALTER TABLE team_member ADD CONSTRAINT FK_6FFBDA17597D3FE FOREIGN KEY (member_id) REFERENCES member (id) ON DELETE CASCADE');
        $this->addSql('ALTER TABLE tournament DROP FOREIGN KEY FK_BD5FB8D972C9FE54');
        $this->addSql('DROP INDEX IDX_BD5FB8D972C9FE54 ON tournament');
        $this->addSql('ALTER TABLE tournament CHANGE tournament_creator_id_id tournament_creator_id INT DEFAULT NULL');
        $this->addSql('ALTER TABLE tournament ADD CONSTRAINT FK_BD5FB8D9B42AEFC FOREIGN KEY (tournament_creator_id) REFERENCES user (id)');
        $this->addSql('CREATE UNIQUE INDEX UNIQ_BD5FB8D9B42AEFC ON tournament (tournament_creator_id)');
        $this->addSql('ALTER TABLE team DROP FOREIGN KEY FK_C4E0A61F33D1A3E7');
        $this->addSql('DROP INDEX IDX_C4E0A61F33D1A3E7 ON team');
        $this->addSql('ALTER TABLE team DROP tournament_id, DROP status, DROP total_point');
    }
}
