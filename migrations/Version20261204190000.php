<?php

declare(strict_types=1);

namespace DoctrineMigrations;

use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;

/**
 * Bannière 3D (wwc3d) activable par le maître.
 */
final class Version20261204190000 extends AbstractMigration
{
    public function getDescription(): string
    {
        return 'Ajoute la colonne game.banniere3d (bannière 3D des joueurs, activée par défaut)';
    }

    public function up(Schema $schema): void
    {
        $this->addSql('ALTER TABLE game ADD banniere3d TINYINT(1) DEFAULT 1 NOT NULL');
    }

    public function down(Schema $schema): void
    {
        $this->addSql('ALTER TABLE game DROP banniere3d');
    }
}
