<?php

declare(strict_types=1);

namespace DoctrineMigrations;

use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;

/**
 * Journal des pénalités de fin de mois (consultable par le maître depuis le début de la partie).
 */
final class Version20261205080000 extends AbstractMigration
{
    public function getDescription(): string
    {
        return 'Crée la table penalite (journal des pénalités par équipe et par mois)';
    }

    public function up(Schema $schema): void
    {
        $this->addSql('CREATE TABLE penalite (id INT AUTO_INCREMENT NOT NULL, equipe_id INT NOT NULL, periode INT NOT NULL, type VARCHAR(20) NOT NULL, role VARCHAR(100) DEFAULT NULL, projet VARCHAR(255) DEFAULT NULL, quantite INT NOT NULL, cout_impose DOUBLE PRECISION NOT NULL, forfait DOUBLE PRECISION NOT NULL, details JSON NOT NULL COMMENT \'(DC2Type:json)\', INDEX IDX_C62D8C5D6D861B89 (equipe_id), INDEX idx_penalite_periode (periode), PRIMARY KEY(id)) DEFAULT CHARACTER SET utf8mb4 COLLATE `utf8mb4_unicode_ci` ENGINE = InnoDB');
        $this->addSql('ALTER TABLE penalite ADD CONSTRAINT FK_C62D8C5D6D861B89 FOREIGN KEY (equipe_id) REFERENCES equipe (id) ON DELETE CASCADE');
    }

    public function down(Schema $schema): void
    {
        $this->addSql('DROP TABLE penalite');
    }
}
