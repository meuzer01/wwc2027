<?php

namespace App\Entity;

use Doctrine\Common\Collections\ArrayCollection;
use Doctrine\Common\Collections\Collection;
use Doctrine\ORM\Mapping as ORM;

/**
 * Game
 */
#[ORM\Entity(repositoryClass: 'App\Repository\GameRepository')]
#[ORM\Table]
class Game
{
    public $cle;
    /**
     * @var integer
     */
    #[ORM\Column(name: 'id', type: 'integer')]
    #[ORM\Id]
    #[ORM\GeneratedValue(strategy: 'AUTO')]
    private $id;

    #[ORM\Column(name: 'periode', type: 'integer')]
    private int $periode=1;

    #[ORM\Column(name: 'nbpoints', type: 'integer')]
    private int $nbpoints=20;

    #[ORM\Column(name: 'nbpointsmax', type: 'integer')]
    private int $nbpointsmax=5;

    #[ORM\Column(name: 'nbequipes', type: 'integer')]
    private int $nbequipes=4;

    #[ORM\Column(name: 'coeffChargePat', type: 'float')]
    private float $coeffChargePat = 0.42;

    #[ORM\Column(name: 'coeffChargeSalaire', type: 'float')]
    private float $coeffChargeSalaire = 0.78;

    #[ORM\Column(name: 'tauxdecouvert', type: 'float')]
    private int $tauxdecouvert = 16;

    #[ORM\Column(name: 'locationMateriel', type: 'float')]
    private int $locationMateriel = 250; //l'unit�
    #[ORM\Column(name: 'montantImpot', type: 'float')]
    private int $montantImpot = 500;

    #[ORM\Column(name: 'tauxInteret', type: 'float')]
    private int $tauxInteret = 10;

    #[ORM\Column(name: 'coeffElectricite', type: 'float')]
    private int $coeffElectricite = 25;

    #[ORM\Column(name: 'coeffTelephonie', type: 'float')]
    private int $coeffTelephonie = 50;
    #[ORM\Column(name: 'coeffDeplacement', type: 'float')]
    private int $coeffDeplacement = 200;
    #[ORM\Column(name: 'coeffAutres', type: 'float')]
    private int $coeffAutres = 50;

    #[ORM\Column(name: 'penaliteMachine', type: 'float')]
    private int $penaliteMachine = 500;
    #[ORM\Column(name: 'penaliteSurface', type: 'float')]
    private int $penaliteSurface = 500;
    #[ORM\Column(name: 'penaliteFreelance', type: 'float')]
    private int $penaliteFreelance = 1000;

    #[ORM\Column(name: 'nbJourMois', type: 'integer')]
    private int $nbJourMois = 20;

    /**
     * @var string
     */
    #[ORM\Column(name: 'nompartie', type: 'string', length: 150)]
    private $nompartie;

    #[ORM\Column(name: 'pause', type: 'boolean')]
    private bool $pause=true;

    /** Bannière 3D (wwc3d) affichée aux joueurs ; le maître peut la désactiver */
    #[ORM\Column(name: 'banniere3d', type: 'boolean', options: ['default' => true])]
    private bool $banniere3d = true;

    #[ORM\Column(name: 'active', type: 'boolean')]
    private bool $active=false;

    #[ORM\Column(name: 'phase', type: 'string', length: 2)]
    private string $phase = '1a';

    /**
     * @var string
     */
    #[ORM\Column(name: 'timenext', type: 'string', length: 20)]
    private $timenext;

    #[ORM\Column(name: 'initTresorerieDecaissement', type: 'float')]
    private int $initTresorerieDecaissement = 6000;

    #[ORM\Column(name: 'initActifMateriel', type: 'float')]
    private int $initActifMateriel = 6000;

    #[ORM\Column(name: 'initActifDispo', type: 'float')]
    private int $initActifDispo = 9000;

    #[ORM\Column(name: 'initMateriel', type: 'integer')]
    private int $initMateriel = 3;

    #[ORM\OneToMany(targetEntity: 'Surface', mappedBy: 'game')]
    private Collection $surfaces;

    public function __construct(#[ORM\ManyToOne(targetEntity: 'App\Entity\User')]
    private User $maitre)
    {
        $this->surfaces = new ArrayCollection();
    }

    /**
     * Get id
     *
     * @return integer
     */
    public function getId()
    {
        return $this->id;
    }

    /**
     * Set periode
     *
     * @param integer $periode
     */
    public function setPeriode($periode): static
    {
        $this->periode = $periode;

        return $this;
    }

    /**
     * Get periode
     *
     * @return integer
     */
    public function getPeriode()
    {
        return $this->periode;
    }

    /**
     * Set nbequipes
     *
     * @param integer $nbequipes
     */
    public function setNbequipes($nbequipes): static
    {
        $this->nbequipes = $nbequipes;

        return $this;
    }

    /**
     * Get nbequipes
     *
     * @return integer
     */
    public function getNbequipes()
    {
        return $this->nbequipes;
    }

    /**
     * Set nompartie
     *
     * @param string $nompartie
     */
    public function setNompartie($nompartie): static
    {
        $this->nompartie = $nompartie;

        return $this;
    }

    /**
     * Get nompartie
     *
     * @return string
     */
    public function getNompartie()
    {
        return $this->nompartie;
    }

    /**
     * Set pause
     *
     * @param boolean $pause
     */
    public function setPause($pause): static
    {
        $this->pause = $pause;

        return $this;
    }

    /**
     * Get pause
     *
     * @return boolean
     */
    public function getPause()
    {
        return $this->pause;
    }

    public function isBanniere3d(): bool
    {
        return $this->banniere3d;
    }

    public function setBanniere3d(bool $banniere3d): static
    {
        $this->banniere3d = $banniere3d;

        return $this;
    }

    /**
     * Set phase
     *
     * @param integer $phase
     */
    public function setPhase($phase): static
    {
        $this->phase = $phase;

        return $this;
    }

    /**
     * Get phase
     *
     * @return integer
     */
    public function getPhase()
    {
        return $this->phase;
    }

    /**
     * Set timenext
     *
     * @param string $timenext
     */
    public function setTimenext($timenext): static
    {
        $this->timenext = $timenext;

        return $this;
    }

    /**
     * Get timenext
     *
     * @return string
     */
    public function getTimenext()
    {
        return $this->timenext;
    }

    /**
     * Fixe la fin de la phase en cours à maintenant + durée.
     * L'instant est stocké en horodatage Unix (secondes) dans timenext.
     */
    public function demarrerPhase(int $dureeMinutes): static
    {
        $this->timenext = (string) (time() + $dureeMinutes * 60);

        return $this;
    }

    /**
     * Horodatage Unix de fin de phase, ou null si non défini
     * (ou ancienne valeur « HH:MM » enregistrée avant ce format).
     */
    public function getFinPhaseTimestamp(): ?int
    {
        return ctype_digit((string) $this->timenext) ? (int) $this->timenext : null;
    }

    /**
     * Heure de fin de phase à afficher (HH:MM, heure de Paris).
     */
    public function getFinPhaseTexte(): string
    {
        $fin = $this->getFinPhaseTimestamp();
        if ($fin === null) {
            return (string) $this->timenext;
        }

        return (new \DateTime('@'.$fin))->setTimezone(new \DateTimeZone('Europe/Paris'))->format('H:i');
    }

    /**
     * Set maitre
     *
     */
    public function setMaitre(\App\Entity\User $maitre = null): static
    {
        $this->maitre = $maitre;

        return $this;
    }

    /**
     * Get maitre
     */
    public function getMaitre(): \App\Entity\User
    {
        return $this->maitre;
    }

    /**
     * Set active
     *
     * @param boolean $active
     */
    public function setActive($active): static
    {
        $this->active = $active;

        return $this;
    }

    /**
     * Get active
     *
     * @return boolean
     */
    public function getActive()
    {
        return $this->active;
    }

    /**
     * Set nbpoints
     *
     * @param integer $nbpoints
     */
    public function setNbpoints($nbpoints): static
    {
        $this->nbpoints = $nbpoints;

        return $this;
    }

    /**
     * Get nbpoints
     *
     * @return integer
     */
    public function getNbpoints()
    {
        return $this->nbpoints;
    }

    /**
     * Set nbpointsmax
     *
     * @param integer $nbpointsmax
     */
    public function setNbpointsmax($nbpointsmax): static
    {
        $this->nbpointsmax = $nbpointsmax;

        return $this;
    }

    /**
     * Get nbpointsmax
     *
     * @return integer
     */
    public function getNbpointsmax()
    {
        return $this->nbpointsmax;
    }

    /**
     * Set coeffChargePat
     *
     * @param float $coeffChargePat
     */
    public function setCoeffChargePat($coeffChargePat): static
    {
        $this->coeffChargePat = $coeffChargePat;

        return $this;
    }

    /**
     * Get coeffChargePat
     *
     * @return float
     */
    public function getCoeffChargePat()
    {
        return $this->coeffChargePat;
    }

    /**
     * Set coeffChargeSalaire
     *
     * @param float $coeffChargeSalaire
     */
    public function setCoeffChargeSalaire($coeffChargeSalaire): static
    {
        $this->coeffChargeSalaire = $coeffChargeSalaire;

        return $this;
    }

    /**
     * Get coeffChargeSalaire
     *
     * @return float
     */
    public function getCoeffChargeSalaire()
    {
        return $this->coeffChargeSalaire;
    }

    /**
     * Set tauxdecouvert
     *
     * @param float $tauxdecouvert
     */
    public function setTauxdecouvert($tauxdecouvert): static
    {
        $this->tauxdecouvert = $tauxdecouvert;

        return $this;
    }

    /**
     * Get tauxdecouvert
     *
     * @return float
     */
    public function getTauxdecouvert()
    {
        return $this->tauxdecouvert;
    }

    /**
     * Set locationMateriel
     *
     * @param float $locationMateriel
     */
    public function setLocationMateriel($locationMateriel): static
    {
        $this->locationMateriel = $locationMateriel;

        return $this;
    }

    /**
     * Get locationMateriel
     *
     * @return float
     */
    public function getLocationMateriel()
    {
        return $this->locationMateriel;
    }

    /**
     * Set montantImpot
     *
     * @param float $montantImpot
     */
    public function setMontantImpot($montantImpot): static
    {
        $this->montantImpot = $montantImpot;

        return $this;
    }

    /**
     * Get montantImpot
     *
     * @return float
     */
    public function getMontantImpot()
    {
        return $this->montantImpot;
    }

    /**
     * Set tauxInteret
     *
     * @param float $tauxInteret
     */
    public function setTauxInteret($tauxInteret): static
    {
        $this->tauxInteret = $tauxInteret;

        return $this;
    }

    /**
     * Get tauxInteret
     *
     * @return float
     */
    public function getTauxInteret()
    {
        return $this->tauxInteret;
    }

    /**
     * Set coeffElectricite
     *
     * @param float $coeffElectricite
     */
    public function setCoeffElectricite($coeffElectricite): static
    {
        $this->coeffElectricite = $coeffElectricite;

        return $this;
    }

    /**
     * Get coeffElectricite
     *
     * @return float
     */
    public function getCoeffElectricite()
    {
        return $this->coeffElectricite;
    }

    /**
     * Set coeffTelephonie
     *
     * @param float $coeffTelephonie
     */
    public function setCoeffTelephonie($coeffTelephonie): static
    {
        $this->coeffTelephonie = $coeffTelephonie;

        return $this;
    }

    /**
     * Get coeffTelephonie
     *
     * @return float
     */
    public function getCoeffTelephonie()
    {
        return $this->coeffTelephonie;
    }

    /**
     * Set coeffDeplacement
     *
     * @param float $coeffDeplacement
     */
    public function setCoeffDeplacement($coeffDeplacement): static
    {
        $this->coeffDeplacement = $coeffDeplacement;

        return $this;
    }

    /**
     * Get coeffDeplacement
     *
     * @return float
     */
    public function getCoeffDeplacement()
    {
        return $this->coeffDeplacement;
    }

    /**
     * Set coeffAutres
     *
     * @param float $coeffAutres
     */
    public function setCoeffAutres($coeffAutres): static
    {
        $this->coeffAutres = $coeffAutres;

        return $this;
    }

    /**
     * Get coeffAutres
     *
     * @return float
     */
    public function getCoeffAutres()
    {
        return $this->coeffAutres;
    }

    /**
     * Set penaliteMachine
     *
     * @param float $penaliteMachine
     */
    public function setPenaliteMachine($penaliteMachine): static
    {
        $this->penaliteMachine = $penaliteMachine;

        return $this;
    }

    /**
     * Get penaliteMachine
     *
     * @return float
     */
    public function getPenaliteMachine()
    {
        return $this->penaliteMachine;
    }

    /**
     * Set penaliteSurface
     *
     * @param float $penaliteSurface
     */
    public function setPenaliteSurface($penaliteSurface): static
    {
        $this->penaliteSurface = $penaliteSurface;

        return $this;
    }

    /**
     * Get penaliteSurface
     *
     * @return float
     */
    public function getPenaliteSurface()
    {
        return $this->penaliteSurface;
    }

    /**
     * Set penaliteFreelance
     *
     * @param float $penaliteFreelance
     */
    public function setPenaliteFreelance($penaliteFreelance): static
    {
        $this->penaliteFreelance = $penaliteFreelance;

        return $this;
    }

    /**
     * Get penaliteFreelance
     *
     * @return float
     */
    public function getPenaliteFreelance()
    {
        return $this->penaliteFreelance;
    }

    /**
     * Set nbJourMois
     *
     * @param integer $nbJourMois
     */
    public function setNbJourMois($nbJourMois): static
    {
        $this->nbJourMois = $nbJourMois;

        return $this;
    }

    /**
     * Get nbJourMois
     *
     * @return integer
     */
    public function getNbJourMois()
    {
        return $this->nbJourMois;
    }

    /**
     * Set cle
     *
     * @param string $cle
     */
    public function setCle($cle): static
    {
        $this->cle = $cle;

        return $this;
    }

    /**
     * Get cle
     *
     * @return string
     */
    public function getCle()
    {
        return $this->cle;
    }

    /**
     * Set initTresorerieDecaissement
     *
     * @param float $initTresorerieDecaissement
     */
    public function setInitTresorerieDecaissement($initTresorerieDecaissement): static
    {
        $this->initTresorerieDecaissement = $initTresorerieDecaissement;

        return $this;
    }

    /**
     * Get initTresorerieDecaissement
     *
     * @return float
     */
    public function getInitTresorerieDecaissement()
    {
        return $this->initTresorerieDecaissement;
    }

    /**
     * Set initActifMateriel
     *
     * @param float $initActifMateriel
     */
    public function setInitActifMateriel($initActifMateriel): static
    {
        $this->initActifMateriel = $initActifMateriel;

        return $this;
    }

    /**
     * Get initActifMateriel
     *
     * @return float
     */
    public function getInitActifMateriel()
    {
        return $this->initActifMateriel;
    }

    /**
     * Set initActifDispo
     *
     * @param float $initActifDispo
     */
    public function setInitActifDispo($initActifDispo): static
    {
        $this->initActifDispo = $initActifDispo;

        return $this;
    }

    /**
     * Get initActifDispo
     *
     * @return float
     */
    public function getInitActifDispo()
    {
        return $this->initActifDispo;
    }

    /**
     * Set initMateriel
     *
     * @param integer $initMateriel
     */
    public function setInitMateriel($initMateriel): static
    {
        $this->initMateriel = $initMateriel;

        return $this;
    }

    /**
     * Get initMateriel
     *
     * @return integer
     */
    public function getInitMateriel()
    {
        return $this->initMateriel;
    }

    public function incPeriode(): void {
        if ($this->periode < 12) {
            $this->periode++;
        } else {
            $this->periode=1;
        }
    }

    public function periodeTexte(): string {
        $calendrier = ['Décembre', 'Janvier', 'Février', 'Mars', 'Avril', 'Mai', 'Juin', 'Juillet', 'Août', 'Septembre', 'Octobre', 'Novembre', 'Décembre'];

        return $calendrier[$this->periode];
    }

    /**
     * @return Collection|Surface[]
     */
    public function getSurfaces(): Collection
    {
        return $this->surfaces;
    }

    public function addSurface(Surface $surface): self
    {
        if (!$this->surfaces->contains($surface)) {
            $this->surfaces[] = $surface;
            $surface->setGame($this);
        }

        return $this;
    }

    public function removeSurface(Surface $surface): self
    {
        if ($this->surfaces->contains($surface)) {
            $this->surfaces->removeElement($surface);
            // set the owning side to null (unless already changed)
            if ($surface->getGame() === $this) {
                $surface->setGame(null);
            }
        }

        return $this;
    }
}
