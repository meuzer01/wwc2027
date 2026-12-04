<?php

namespace App\Entity;

use Doctrine\ORM\Mapping as ORM;

/**
 * Instantané complet d'une partie, enregistré au moment où le maître quitte une étape.
 * Sert au retour arrière : on restaure l'état exact de la partie à la fin de cette étape
 * (saisies des joueurs comprises).
 */
#[ORM\Entity(repositoryClass: 'App\Repository\SauvegardeRepository')]
#[ORM\Table(name: 'sauvegarde')]
#[ORM\Index(columns: ['game_id', 'id'], name: 'idx_sauvegarde_game')]
class Sauvegarde
{
    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column(type: 'integer')]
    private ?int $id = null;

    #[ORM\ManyToOne]
    #[ORM\JoinColumn(nullable: false, onDelete: 'CASCADE')]
    private Game $game;

    /** Mois de la partie au moment de la sauvegarde */
    #[ORM\Column(type: 'integer')]
    private int $periode;

    /** Étape que le maître venait de terminer (1a, 1b, 2a, 2b, 3) */
    #[ORM\Column(type: 'string', length: 2)]
    private string $phase;

    #[ORM\Column(type: 'datetime_immutable')]
    private \DateTimeImmutable $creeLe;

    /** Lignes des tables de la partie, au format JSON */
    #[ORM\Column(type: 'json')]
    private array $donnees;

    public function __construct(Game $game, int $periode, string $phase, array $donnees)
    {
        $this->game = $game;
        $this->periode = $periode;
        $this->phase = $phase;
        $this->donnees = $donnees;
        $this->creeLe = new \DateTimeImmutable();
    }

    public function getId(): ?int
    {
        return $this->id;
    }

    public function getGame(): Game
    {
        return $this->game;
    }

    public function getPeriode(): int
    {
        return $this->periode;
    }

    public function getPhase(): string
    {
        return $this->phase;
    }

    public function getCreeLe(): \DateTimeImmutable
    {
        return $this->creeLe;
    }

    public function getDonnees(): array
    {
        return $this->donnees;
    }
}
