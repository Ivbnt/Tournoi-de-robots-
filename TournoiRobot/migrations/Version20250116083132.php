<?php

declare(strict_types=1);

namespace DoctrineMigrations;

use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;

/**
 * Auto-generated Migration: Please modify to your needs!
 */
final class Version20250116083132 extends AbstractMigration
{
    public function getDescription(): string
    {
        return '';
    }

    public function up(Schema $schema): void
    {
        // this up() migration is auto-generated, please modify it to your needs
        $this->addSql('CREATE TABLE encounter (id INT AUTO_INCREMENT NOT NULL, tournament_id INT DEFAULT NULL, knockout_tournament_id INT DEFAULT NULL, green_team_id INT DEFAULT NULL, blue_team_id INT DEFAULT NULL, state VARCHAR(255) NOT NULL, score_green INT DEFAULT NULL, score_blue INT DEFAULT NULL, round_number INT DEFAULT NULL, is_forfeit_blue TINYINT(1) DEFAULT NULL, is_forfeit_green TINYINT(1) DEFAULT NULL, is_knockout TINYINT(1) NOT NULL, is_third_place TINYINT(1) NOT NULL, INDEX IDX_69D229CA33D1A3E7 (tournament_id), INDEX IDX_69D229CA8A3AE7BF (knockout_tournament_id), INDEX IDX_69D229CAE6FCC2D (green_team_id), INDEX IDX_69D229CADBE05C8A (blue_team_id), PRIMARY KEY(id)) DEFAULT CHARACTER SET utf8mb4 COLLATE `utf8mb4_unicode_ci` ENGINE = InnoDB');
        $this->addSql('CREATE TABLE knockout_tournament (id INT AUTO_INCREMENT NOT NULL, tournament_id INT DEFAULT NULL, depth INT NOT NULL, INDEX IDX_33FC1B9B33D1A3E7 (tournament_id), PRIMARY KEY(id)) DEFAULT CHARACTER SET utf8mb4 COLLATE `utf8mb4_unicode_ci` ENGINE = InnoDB');
        $this->addSql('CREATE TABLE `member` (id INT AUTO_INCREMENT NOT NULL, user_id_id INT DEFAULT NULL, email VARCHAR(255) NOT NULL, member_first_name VARCHAR(255) NOT NULL, member_last_name VARCHAR(255) NOT NULL, INDEX IDX_70E4FA789D86650F (user_id_id), PRIMARY KEY(id)) DEFAULT CHARACTER SET utf8mb4 COLLATE `utf8mb4_unicode_ci` ENGINE = InnoDB');
        $this->addSql('CREATE TABLE member_team (member_id INT NOT NULL, team_id INT NOT NULL, INDEX IDX_38688A437597D3FE (member_id), INDEX IDX_38688A43296CD8AE (team_id), PRIMARY KEY(member_id, team_id)) DEFAULT CHARACTER SET utf8mb4 COLLATE `utf8mb4_unicode_ci` ENGINE = InnoDB');
        $this->addSql('CREATE TABLE team (id INT AUTO_INCREMENT NOT NULL, creator_id INT NOT NULL, tournament_id INT DEFAULT NULL, team_name VARCHAR(255) NOT NULL, status VARCHAR(255) NOT NULL, total_point INT NOT NULL, UNIQUE INDEX UNIQ_C4E0A61F8FC28A7D (team_name), INDEX IDX_C4E0A61F61220EA6 (creator_id), INDEX IDX_C4E0A61F33D1A3E7 (tournament_id), PRIMARY KEY(id)) DEFAULT CHARACTER SET utf8mb4 COLLATE `utf8mb4_unicode_ci` ENGINE = InnoDB');
        $this->addSql('CREATE TABLE tournament (id INT AUTO_INCREMENT NOT NULL, tournament_creator_id_id INT DEFAULT NULL, tournament_name VARCHAR(255) NOT NULL, start_date DATE NOT NULL, end_date DATE NOT NULL, place VARCHAR(255) NOT NULL, description VARCHAR(255) NOT NULL, INDEX IDX_BD5FB8D972C9FE54 (tournament_creator_id_id), PRIMARY KEY(id)) DEFAULT CHARACTER SET utf8mb4 COLLATE `utf8mb4_unicode_ci` ENGINE = InnoDB');
        $this->addSql('CREATE TABLE `user` (id INT AUTO_INCREMENT NOT NULL, email VARCHAR(180) NOT NULL, roles JSON NOT NULL, password VARCHAR(255) NOT NULL, user_first_name VARCHAR(255) NOT NULL, user_last_name VARCHAR(255) NOT NULL, UNIQUE INDEX UNIQ_IDENTIFIER_EMAIL (email), PRIMARY KEY(id)) DEFAULT CHARACTER SET utf8mb4 COLLATE `utf8mb4_unicode_ci` ENGINE = InnoDB');
        $this->addSql('CREATE TABLE messenger_messages (id BIGINT AUTO_INCREMENT NOT NULL, body LONGTEXT NOT NULL, headers LONGTEXT NOT NULL, queue_name VARCHAR(190) NOT NULL, created_at DATETIME NOT NULL COMMENT \'(DC2Type:datetime_immutable)\', available_at DATETIME NOT NULL COMMENT \'(DC2Type:datetime_immutable)\', delivered_at DATETIME DEFAULT NULL COMMENT \'(DC2Type:datetime_immutable)\', INDEX IDX_75EA56E0FB7336F0 (queue_name), INDEX IDX_75EA56E0E3BD61CE (available_at), INDEX IDX_75EA56E016BA31DB (delivered_at), PRIMARY KEY(id)) DEFAULT CHARACTER SET utf8mb4 COLLATE `utf8mb4_unicode_ci` ENGINE = InnoDB');
        $this->addSql('ALTER TABLE encounter ADD CONSTRAINT FK_69D229CA33D1A3E7 FOREIGN KEY (tournament_id) REFERENCES tournament (id)');
        $this->addSql('ALTER TABLE encounter ADD CONSTRAINT FK_69D229CA8A3AE7BF FOREIGN KEY (knockout_tournament_id) REFERENCES knockout_tournament (id)');
        $this->addSql('ALTER TABLE encounter ADD CONSTRAINT FK_69D229CAE6FCC2D FOREIGN KEY (green_team_id) REFERENCES team (id)');
        $this->addSql('ALTER TABLE encounter ADD CONSTRAINT FK_69D229CADBE05C8A FOREIGN KEY (blue_team_id) REFERENCES team (id)');
        $this->addSql('ALTER TABLE knockout_tournament ADD CONSTRAINT FK_33FC1B9B33D1A3E7 FOREIGN KEY (tournament_id) REFERENCES tournament (id)');
        $this->addSql('ALTER TABLE `member` ADD CONSTRAINT FK_70E4FA789D86650F FOREIGN KEY (user_id_id) REFERENCES `user` (id)');
        $this->addSql('ALTER TABLE member_team ADD CONSTRAINT FK_38688A437597D3FE FOREIGN KEY (member_id) REFERENCES `member` (id) ON DELETE CASCADE');
        $this->addSql('ALTER TABLE member_team ADD CONSTRAINT FK_38688A43296CD8AE FOREIGN KEY (team_id) REFERENCES team (id) ON DELETE CASCADE');
        $this->addSql('ALTER TABLE team ADD CONSTRAINT FK_C4E0A61F61220EA6 FOREIGN KEY (creator_id) REFERENCES `user` (id)');
        $this->addSql('ALTER TABLE team ADD CONSTRAINT FK_C4E0A61F33D1A3E7 FOREIGN KEY (tournament_id) REFERENCES tournament (id)');
        $this->addSql('ALTER TABLE tournament ADD CONSTRAINT FK_BD5FB8D972C9FE54 FOREIGN KEY (tournament_creator_id_id) REFERENCES `user` (id)');
    }

    public function down(Schema $schema): void
    {
        // this down() migration is auto-generated, please modify it to your needs
        $this->addSql('ALTER TABLE encounter DROP FOREIGN KEY FK_69D229CA33D1A3E7');
        $this->addSql('ALTER TABLE encounter DROP FOREIGN KEY FK_69D229CA8A3AE7BF');
        $this->addSql('ALTER TABLE encounter DROP FOREIGN KEY FK_69D229CAE6FCC2D');
        $this->addSql('ALTER TABLE encounter DROP FOREIGN KEY FK_69D229CADBE05C8A');
        $this->addSql('ALTER TABLE knockout_tournament DROP FOREIGN KEY FK_33FC1B9B33D1A3E7');
        $this->addSql('ALTER TABLE `member` DROP FOREIGN KEY FK_70E4FA789D86650F');
        $this->addSql('ALTER TABLE member_team DROP FOREIGN KEY FK_38688A437597D3FE');
        $this->addSql('ALTER TABLE member_team DROP FOREIGN KEY FK_38688A43296CD8AE');
        $this->addSql('ALTER TABLE team DROP FOREIGN KEY FK_C4E0A61F61220EA6');
        $this->addSql('ALTER TABLE team DROP FOREIGN KEY FK_C4E0A61F33D1A3E7');
        $this->addSql('ALTER TABLE tournament DROP FOREIGN KEY FK_BD5FB8D972C9FE54');
        $this->addSql('DROP TABLE encounter');
        $this->addSql('DROP TABLE knockout_tournament');
        $this->addSql('DROP TABLE `member`');
        $this->addSql('DROP TABLE member_team');
        $this->addSql('DROP TABLE team');
        $this->addSql('DROP TABLE tournament');
        $this->addSql('DROP TABLE `user`');
        $this->addSql('DROP TABLE messenger_messages');
    }
}
