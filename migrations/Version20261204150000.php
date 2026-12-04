<?php

declare(strict_types=1);

namespace DoctrineMigrations;

use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;

/**
 * Mots de passe des joueurs consultables (chiffrés) dans le back-office.
 */
final class Version20261204150000 extends AbstractMigration
{
    public function getDescription(): string
    {
        return 'Ajoute la colonne user.mot_de_passe_chiffre';
    }

    public function up(Schema $schema): void
    {
        $this->addSql('ALTER TABLE `user` ADD mot_de_passe_chiffre LONGTEXT DEFAULT NULL');
    }

    public function down(Schema $schema): void
    {
        $this->addSql('ALTER TABLE `user` DROP mot_de_passe_chiffre');
    }
}
