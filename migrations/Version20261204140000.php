<?php

declare(strict_types=1);

namespace DoctrineMigrations;

use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;

/**
 * Historique des étapes de jeu (retour arrière du maître).
 */
final class Version20261204140000 extends AbstractMigration
{
    public function getDescription(): string
    {
        return 'Crée la table sauvegarde (instantanés de partie pour le retour arrière)';
    }

    public function up(Schema $schema): void
    {
        $this->addSql('CREATE TABLE sauvegarde (id INT AUTO_INCREMENT NOT NULL, game_id INT NOT NULL, periode INT NOT NULL, phase VARCHAR(2) NOT NULL, cree_le DATETIME NOT NULL COMMENT \'(DC2Type:datetime_immutable)\', donnees JSON NOT NULL COMMENT \'(DC2Type:json)\', INDEX IDX_45699B77E48FD905 (game_id), INDEX idx_sauvegarde_game (game_id, id), PRIMARY KEY(id)) DEFAULT CHARACTER SET utf8mb4 COLLATE `utf8mb4_unicode_ci` ENGINE = InnoDB');
        $this->addSql('ALTER TABLE sauvegarde ADD CONSTRAINT FK_45699B77E48FD905 FOREIGN KEY (game_id) REFERENCES game (id) ON DELETE CASCADE');
    }

    public function down(Schema $schema): void
    {
        $this->addSql('DROP TABLE sauvegarde');
    }
}
