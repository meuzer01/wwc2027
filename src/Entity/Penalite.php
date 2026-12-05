<?php

namespace App\Entity;

use App\Repository\PenaliteRepository;
use Doctrine\ORM\Mapping as ORM;

/**
 * Journal des pénalités : une ligne par intervention de l'application lors du calcul de fin de mois
 * (freelances imposés, matériel ou surface insuffisants). Conservé depuis le début de la partie
 * pour que le maître puisse expliquer chaque pénalité aux joueurs.
 */
#[ORM\Entity(repositoryClass: PenaliteRepository::class)]
#[ORM\Index(columns: ['periode'], name: 'idx_penalite_periode')]
class Penalite
{
    /** Plus de jours affectés aux projets que de jours disponibles pour un rôle */
    public const PLANNING = 'planning';
    /** Projet arrivé à échéance sans assez de jours réalisés : l'application le termine avec des freelances */
    public const PROJET = 'projet';
    /** Moins d'ordinateurs que de salariés */
    public const MATERIEL = 'materiel';
    /** Plus de salariés que la capacité des locaux */
    public const SURFACE = 'surface';
    /** Aucuns locaux choisis */
    public const SANS_SURFACE = 'sans_surface';

    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column(type: 'integer')]
    private ?int $id = null;

    #[ORM\ManyToOne]
    #[ORM\JoinColumn(nullable: false, onDelete: 'CASCADE')]
    private Equipe $equipe;

    #[ORM\Column(type: 'integer')]
    private int $periode;

    #[ORM\Column(type: 'string', length: 20)]
    private string $type;

    /** Rôle concerné (libellé figé au moment du calcul) */
    #[ORM\Column(type: 'string', length: 100, nullable: true)]
    private ?string $role = null;

    /** Projet concerné (titre de l'offre) */
    #[ORM\Column(type: 'string', length: 255, nullable: true)]
    private ?string $projet = null;

    /** Jours de freelance imposés, ordinateurs manquants ou salariés en trop selon le type */
    #[ORM\Column(type: 'integer')]
    private int $quantite = 0;

    /** Coût de ce que l'application a imposé (freelances, location, loyer) */
    #[ORM\Column(type: 'float')]
    private float $coutImpose = 0;

    /** Pénalité forfaitaire prévue par les règles de la partie */
    #[ORM\Column(type: 'float')]
    private float $forfait = 0;

    /** Chiffres utiles à l'explication (prévu, possible, nécessaire, fait…) */
    #[ORM\Column(type: 'json')]
    private array $details = [];

    public function __construct(Equipe $equipe, int $periode, string $type)
    {
        $this->equipe = $equipe;
        $this->periode = $periode;
        $this->type = $type;
    }

    public function getId(): ?int { return $this->id; }
    public function getEquipe(): Equipe { return $this->equipe; }
    public function getPeriode(): int { return $this->periode; }
    public function getType(): string { return $this->type; }

    public function getRole(): ?string { return $this->role; }
    public function setRole(?string $role): static { $this->role = $role; return $this; }

    public function getProjet(): ?string { return $this->projet; }
    public function setProjet(?string $projet): static { $this->projet = $projet; return $this; }

    public function getQuantite(): int { return $this->quantite; }
    public function setQuantite(int $quantite): static { $this->quantite = $quantite; return $this; }

    public function getCoutImpose(): float { return $this->coutImpose; }
    public function setCoutImpose(float $cout): static { $this->coutImpose = $cout; return $this; }

    public function getForfait(): float { return $this->forfait; }
    public function setForfait(float $forfait): static { $this->forfait = $forfait; return $this; }

    public function getDetails(): array { return $this->details; }
    public function setDetails(array $details): static { $this->details = $details; return $this; }
    public function detail(string $cle, mixed $defaut = null): mixed { return $this->details[$cle] ?? $defaut; }

    /** Ce que la pénalité a coûté à l'équipe ce mois-là */
    public function getTotal(): float
    {
        return $this->coutImpose + $this->forfait;
    }
}
