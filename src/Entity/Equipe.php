<?php

namespace App\Entity;

use Doctrine\Common\Collections\ArrayCollection;
use Doctrine\Common\Collections\Collection;
use Doctrine\ORM\Mapping as ORM;

/**
 * Equipe
 */
#[ORM\Entity(repositoryClass: 'App\Repository\EquipeRepository')]
#[ORM\Table]
class Equipe
{
    public $tresorerie;
    /**
     * @var integer
     */
    #[ORM\Column(name: 'id', type: 'integer')]
    #[ORM\Id]
    #[ORM\GeneratedValue(strategy: 'AUTO')]
    private $id;

    /**
     * @var string
     */
    #[ORM\Column(name: 'nom', type: 'string', length: 100)]
    private $nom;

    #[ORM\ManyToOne(targetEntity: 'Game')]
    private ?Game $game = null;

    #[ORM\ManyToOne(targetEntity: 'Surface')]
    private ?Surface $surface = null;

    #[ORM\Column(name: 'materiel', type: 'float')]
    private int $materiel = 3;

    #[ORM\Column(name: 'materiel_loue', type: 'float')]
    private int $materielLoue = 0;

    #[ORM\Column(name: 'achat_materiel', type: 'float')]
    private int $achatMateriel = 0;

    #[ORM\ManyToOne(targetEntity: 'App\Entity\User', inversedBy: 'equipes')]
    private ?User $user = null;

    #[ORM\OneToMany(targetEntity: 'EquipeRole', mappedBy: 'equipe', cascade: ['remove'])]
    private Collection $roles;

    #[ORM\OneToMany(targetEntity: 'Proposition', mappedBy: 'equipe')]
    private Collection $propositions;

    #[ORM\Column(name: 'produit_ca', type: 'float')]
    private float $produit_ca = 0;

    #[ORM\Column(name: 'benefice', type: 'float')]
    private float $benefice = 0;

    #[ORM\Column(name: 'log', type: 'text')]
    private string $log = '';

    #[ORM\Column(name: 'materielamortir', type: 'float')]
    private float $materielAmortir = 0;

    #[ORM\Column(name: 'actif_materiel', type: 'float')]
    private float $actif_materiel = 6000;

    #[ORM\Column(name: 'actif_creance', type: 'float')]
    private float $actif_creance = 0;

    #[ORM\Column(name: 'actif_dispo', type: 'float')]
    private float $actif_dispo = 9000;

    #[ORM\Column(name: 'actif_total', type: 'float')]
    private float $actif_total = 0;

    #[ORM\Column(name: 'passif_capital', type: 'float')]
    private float $passif_capital = 15000;

    #[ORM\Column(name: 'passif_resultat', type: 'float')]
    private float $passif_resultat = 0;

    #[ORM\Column(name: 'passif_dette_financiere', type: 'float')]
    private float $passif_dette_financiere = 0;

    #[ORM\Column(name: 'passif_dette_fournisseurs', type: 'float')]
    private float $passif_dette_fournisseurs = 0;

    #[ORM\Column(name: 'passif_dette_fiscales', type: 'float')]
    private float $passif_dette_fiscales = 0;

    #[ORM\Column(name: 'passif_decouvert', type: 'float')]
    private float $passif_decouvert = 0;

    #[ORM\Column(name: 'passif_total', type: 'float')]
    private float $passif_total = 0;

    #[ORM\Column(name: 'charges_courantes', type: 'float')]
    private float $charges_courantes = 0;

    #[ORM\Column(name: 'charges_location', type: 'float')]
    private float $charges_location = 0;

    #[ORM\Column(name: 'charges_personnel', type: 'float')]
    private float $charges_personnel = 0;

    #[ORM\Column(name: 'charges_freelances', type: 'float')]
    private float $charges_freelances = 0;

    #[ORM\Column(name: 'charges_impot', type: 'float')]
    private float $charges_impot = 0;

    #[ORM\Column(name: 'charges_amortissements', type: 'float')]
    private float $charges_amortissements = 0;

    #[ORM\Column(name: 'charges_interet', type: 'float')]
    private float $charges_interet = 0;

    #[ORM\Column(name: 'tresorerie_solde_initial', type: 'float')]
    private float $tresorerie_solde_initial = 0;

    #[ORM\Column(name: 'tresorerie_encaissement', type: 'float')]
    private float $tresorerie_encaissement = 6000;

    #[ORM\Column(name: 'tresorerie_decaissement', type: 'float')]
    private float $tresorerie_decaissement = 15000;

    #[ORM\Column(name: 'tresorerie_solde_final', type: 'float')]
    private float $tresorerie_solde_final = 9000;

    #[ORM\Column(name: 'cumul_charge', type: 'float')]
    private float $cumul_charge = 0;

    #[ORM\Column(name: 'cumul_location', type: 'float')]
    private float $cumul_location = 0;

    #[ORM\Column(name: 'cumul_personnel', type: 'float')]
    private float $cumul_personnel = 0;


    #[ORM\Column(name: 'cumul_freelance', type: 'float')]
    private float $cumul_freelance = 0;

    #[ORM\Column(name: 'cumul_interets', type: 'float')]
    private float $cumul_interets = 0;

    #[ORM\Column(name: 'cumul_impots', type: 'float')]
    private float $cumul_impots = 0;

    #[ORM\Column(name: 'cumul_amortissement', type: 'float')]
    private float $cumul_amortissement = 0;

    #[ORM\Column(name: 'cumul_ca', type: 'float')]
    private float $cumul_ca = 0;

    #[ORM\Column(name: 'total_charge', type: 'float')]
    private float $total_charge = 0;

    #[ORM\Column(name: 'total_produit', type: 'float')]
    private float $total_produit = 0;

    #[ORM\Column(name: 'graph_ca', type: 'text')]
    private string $graphCa;

    #[ORM\Column(name: 'graph_nbprojets', type: 'text')]
    private string $graphNbprojets;

    #[ORM\Column(name: 'graph_nbsalaries', type: 'string')]
    private string $graph_Nbsalaries;

    #[ORM\Column(name: 'graph_resultat', type: 'text')]
    private string $graphResultat;

    #[ORM\Column(name: 'couleur', type: 'string', length: 20)]
    private string $couleur= "75,192,192";

    #[ORM\OneToMany(targetEntity: 'MedailleEquipe', mappedBy: 'equipe')]
    private Collection $medailles;


    public function __construct(Game $game)
    {
        $this->setGame($game);
        $this->roles = new ArrayCollection();
        $this->propositions = new ArrayCollection();

        $t = array(0);
        $this->setGraphResultat(json_encode($t));
        $this->setGraphCa(json_encode($t));
        $this->setGraphNbprojets(json_encode($t));
        $t[0] = 3;
        $this->setGraphNbsalaries(json_encode($t));
        $this->medailles = new ArrayCollection();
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
     * Set nom
     *
     * @param string $nom
     */
    public function setNom($nom): static
    {
        $this->nom = $nom;

        return $this;
    }

    /**
     * Get nom
     *
     * @return string
     */
    public function getNom()
    {
        return $this->nom;
    }

    /**
     * Set game
     *
     */
    public function setGame(Game $game = null): static
    {
        $this->game = $game;

        return $this;
    }

    /**
     * Get game
     *
     * @return Game
     */
    public function getGame()
    {
        return $this->game;
    }

    /**
     * Set user
     *
     */
    public function setUser(User $user = null): static
    {
        $this->user = $user;

        return $this;
    }

    /**
     * Get user
     *
     * @return User
     */
    public function getUser()
    {
        return $this->user;
    }

    /**
     * Add roles
     *
     */
    public function addRole(EquipeRole $roles): static
    {
        $this->roles[] = $roles;

        return $this;
    }

    /**
     * Remove roles
     */
    public function removeRole(EquipeRole $roles): void
    {
        $this->roles->removeElement($roles);
    }

    /**
     * Get roles
     *
     * @return Collection
     */
    public function getRoles()
    {
        return $this->roles;
    }

    /**
     * Set materiel
     *
     * @param float $materiel
     */
    public function setMateriel($materiel): static
    {
        $this->materiel = $materiel;

        return $this;
    }

    /**
     * Get materiel
     *
     * @return float
     */
    public function getMateriel()
    {
        return $this->materiel;
    }

    /**
     * Set surface
     *
     */
    public function setSurface(Surface $surface = null): static
    {
        $this->surface = $surface;

        return $this;
    }

    /**
     * Get surface
     *
     * @return Surface
     */
    public function getSurface()
    {
        return $this->surface;
    }

    /**
     * Set produit_ca
     *
     * @param float $produitCa
     */
    public function setProduitCa($produitCa): static
    {
        $this->produit_ca = $produitCa;

        return $this;
    }

    /**
     * Get produit_ca
     *
     * @return float
     */
    public function getProduitCa()
    {
        return $this->produit_ca;
    }

    /**
     * Set benefice
     *
     * @param float $benefice
     */
    public function setBenefice($benefice): static
    {
        $this->benefice = $benefice;

        return $this;
    }

    /**
     * Get benefice
     *
     * @return float
     */
    public function getBenefice()
    {
        return $this->benefice;
    }

    /**
     * Set tresorerie
     *
     * @param float $tresorerie
     */
    public function setTresorerie($tresorerie): static
    {
        $this->tresorerie = $tresorerie;

        return $this;
    }

    /**
     * Get tresorerie
     *
     * @return float
     */
    public function getTresorerie()
    {
        return $this->tresorerie;
    }

    /**
     * Set actif_materiel
     *
     * @param float $actifMateriel
     */
    public function setActifMateriel($actifMateriel): static
    {
        $this->actif_materiel = $actifMateriel;

        return $this;
    }

    /**
     * Get actif_materiel
     *
     * @return float
     */
    public function getActifMateriel()
    {
        return $this->actif_materiel;
    }

    /**
     * Set actif_creance
     *
     * @param float $actifCreance
     */
    public function setActifCreance($actifCreance): static
    {
        $this->actif_creance = $actifCreance;

        return $this;
    }

    /**
     * Get actif_creance
     *
     * @return float
     */
    public function getActifCreance()
    {
        return $this->actif_creance;
    }

    /**
     * Set actif_dispo
     *
     * @param float $actifDispo
     */
    public function setActifDispo($actifDispo): static
    {
        $this->actif_dispo = $actifDispo;

        return $this;
    }

    /**
     * Get actif_dispo
     *
     * @return float
     */
    public function getActifDispo()
    {
        return $this->actif_dispo;
    }

    /**
     * Set actif_total
     *
     * @param float $actifTotal
     */
    public function setActifTotal($actifTotal): static
    {
        $this->actif_total = $actifTotal;

        return $this;
    }

    /**
     * Get actif_total
     *
     * @return float
     */
    public function getActifTotal()
    {
        return $this->actif_total;
    }

    /**
     * Set passif_capital
     *
     * @param float $passifCapital
     */
    public function setPassifCapital($passifCapital): static
    {
        $this->passif_capital = $passifCapital;

        return $this;
    }

    /**
     * Get passif_capital
     *
     * @return float
     */
    public function getPassifCapital()
    {
        return $this->passif_capital;
    }

    /**
     * Set passif_resultat
     *
     * @param float $passifResultat
     */
    public function setPassifResultat($passifResultat): static
    {
        $this->passif_resultat = $passifResultat;

        return $this;
    }

    /**
     * Get passif_resultat
     *
     * @return float
     */
    public function getPassifResultat()
    {
        return $this->passif_resultat;
    }

    /**
     * Set passif_dette_financiere
     *
     * @param float $passifDetteFinanciere
     */
    public function setPassifDetteFinanciere($passifDetteFinanciere): static
    {
        $this->passif_dette_financiere = $passifDetteFinanciere;

        return $this;
    }

    /**
     * Get passif_dette_financiere
     *
     * @return float
     */
    public function getPassifDetteFinanciere()
    {
        return $this->passif_dette_financiere;
    }

    /**
     * Set passif_dette_fournisseurs
     *
     * @param float $passifDetteFournisseurs
     */
    public function setPassifDetteFournisseurs($passifDetteFournisseurs): static
    {
        $this->passif_dette_fournisseurs = $passifDetteFournisseurs;

        return $this;
    }

    /**
     * Get passif_dette_fournisseurs
     *
     * @return float
     */
    public function getPassifDetteFournisseurs()
    {
        return $this->passif_dette_fournisseurs;
    }

    /**
     * Set passif_decouvert
     *
     * @param float $passifDecouvert
     */
    public function setPassifDecouvert($passifDecouvert): static
    {
        $this->passif_decouvert = $passifDecouvert;

        return $this;
    }

    /**
     * Get passif_decouvert
     *
     * @return float
     */
    public function getPassifDecouvert()
    {
        return $this->passif_decouvert;
    }

    /**
     * Set passif_total
     *
     * @param float $passifTotal
     */
    public function setPassifTotal($passifTotal): static
    {
        $this->passif_total = $passifTotal;

        return $this;
    }

    /**
     * Get passif_total
     *
     * @return float
     */
    public function getPassifTotal()
    {
        return $this->passif_total;
    }

    /**
     * Set charges_courantes
     *
     * @param float $chargesCourantes
     */
    public function setChargesCourantes($chargesCourantes): static
    {
        $this->charges_courantes = $chargesCourantes;

        return $this;
    }

    /**
     * Get charges_courantes
     *
     * @return float
     */
    public function getChargesCourantes()
    {
        return $this->charges_courantes;
    }

    /**
     * Set charges_location
     *
     * @param float $chargesLocation
     */
    public function setChargesLocation($chargesLocation): static
    {
        $this->charges_location = $chargesLocation;

        return $this;
    }

    /**
     * Get charges_location
     *
     * @return float
     */
    public function getChargesLocation()
    {
        return $this->charges_location;
    }

    /**
     * Set charges_personnel
     *
     * @param float $chargesPersonnel
     */
    public function setChargesPersonnel($chargesPersonnel): static
    {
        $this->charges_personnel = $chargesPersonnel;

        return $this;
    }

    /**
     * Get charges_personnel
     *
     * @return float
     */
    public function getChargesPersonnel()
    {
        return $this->charges_personnel;
    }

    /**
     * Set charges_freelances
     *
     * @param float $chargesFreelances
     */
    public function setChargesFreelances($chargesFreelances): static
    {
        $this->charges_freelances = $chargesFreelances;

        return $this;
    }

    /**
     * Get charges_freelances
     *
     * @return float
     */
    public function getChargesFreelances()
    {
        return $this->charges_freelances;
    }

    /**
     * Set charges_impot
     *
     * @param float $chargesImpot
     */
    public function setChargesImpot($chargesImpot): static
    {
        $this->charges_impot = $chargesImpot;

        return $this;
    }

    /**
     * Get charges_impot
     *
     * @return float
     */
    public function getChargesImpot()
    {
        return $this->charges_impot;
    }

    /**
     * Set charges_amortissements
     *
     * @param float $chargesAmortissements
     */
    public function setChargesAmortissements($chargesAmortissements): static
    {
        $this->charges_amortissements = $chargesAmortissements;

        return $this;
    }

    /**
     * Get charges_amortissements
     *
     * @return float
     */
    public function getChargesAmortissements()
    {
        return $this->charges_amortissements;
    }

    /**
     * Set charges_interet
     *
     * @param float $chargesInteret
     */
    public function setChargesInteret($chargesInteret): static
    {
        $this->charges_interet = $chargesInteret;

        return $this;
    }

    /**
     * Get charges_interet
     *
     * @return float
     */
    public function getChargesInteret()
    {
        return $this->charges_interet;
    }

    /**
     * Set tresorerie_solde_initial
     *
     * @param float $tresorerieSoldeInitial
     */
    public function setTresorerieSoldeInitial($tresorerieSoldeInitial): static
    {
        $this->tresorerie_solde_initial = $tresorerieSoldeInitial;

        return $this;
    }

    /**
     * Get tresorerie_solde_initial
     *
     * @return float
     */
    public function getTresorerieSoldeInitial()
    {
        return $this->tresorerie_solde_initial;
    }

    /**
     * Set tresorerie_encaissement
     *
     * @param float $tresorerieEncaissement
     */
    public function setTresorerieEncaissement($tresorerieEncaissement): static
    {
        $this->tresorerie_encaissement = $tresorerieEncaissement;

        return $this;
    }

    /**
     * Get tresorerie_encaissement
     *
     * @return float
     */
    public function getTresorerieEncaissement()
    {
        return $this->tresorerie_encaissement;
    }

    /**
     * Set tresorerie_solde_final
     *
     * @param float $tresorerieSoldeFinal
     */
    public function setTresorerieSoldeFinal($tresorerieSoldeFinal): static
    {
        $this->tresorerie_solde_final = $tresorerieSoldeFinal;

        return $this;
    }

    /**
     * Get tresorerie_solde_final
     *
     * @return float
     */
    public function getTresorerieSoldeFinal()
    {
        return $this->tresorerie_solde_final;
    }

    /**
     * Add propositions
     *
     */
    public function addProposition(\App\Entity\Proposition $propositions): static
    {
        $this->propositions[] = $propositions;

        return $this;
    }

    /**
     * Remove propositions
     */
    public function removeProposition(\App\Entity\Proposition $propositions): void
    {
        $this->propositions->removeElement($propositions);
    }

    /**
     * Get propositions
     *
     * @return Collection
     */
    public function getPropositions()
    {
        return $this->propositions;
    }

    /**
     * Set passif_dette_fiscales
     *
     * @param float $passifDetteFiscales
     */
    public function setPassifDetteFiscales($passifDetteFiscales): static
    {
        $this->passif_dette_fiscales = $passifDetteFiscales;

        return $this;
    }

    /**
     * Get passif_dette_fiscales
     *
     * @return float
     */
    public function getPassifDetteFiscales()
    {
        return $this->passif_dette_fiscales;
    }

    /**
     * Set cumul_charge
     *
     * @param float $cumulCharge
     */
    public function setCumulCharge($cumulCharge): static
    {
        $this->cumul_charge = $cumulCharge;

        return $this;
    }

    /**
     * Get cumul_charge
     *
     * @return float
     */
    public function getCumulCharge()
    {
        return $this->cumul_charge;
    }

    /**
     * Set cumul_location
     *
     * @param float $cumulLocation
     */
    public function setCumulLocation($cumulLocation): static
    {
        $this->cumul_location = $cumulLocation;

        return $this;
    }

    /**
     * Get cumul_location
     *
     * @return float
     */
    public function getCumulLocation()
    {
        return $this->cumul_location;
    }

    /**
     * Set cumul_personnel
     *
     * @param float $cumulPersonnel
     */
    public function setCumulPersonnel($cumulPersonnel): static
    {
        $this->cumul_personnel = $cumulPersonnel;

        return $this;
    }

    /**
     * Get cumul_personnel
     *
     * @return float
     */
    public function getCumulPersonnel()
    {
        return $this->cumul_personnel;
    }

    /**
     * Set cumul_freelance
     *
     * @param float $cumulFreelance
     */
    public function setCumulFreelance($cumulFreelance): static
    {
        $this->cumul_freelance = $cumulFreelance;

        return $this;
    }

    /**
     * Get cumul_freelance
     *
     * @return float
     */
    public function getCumulFreelance()
    {
        return $this->cumul_freelance;
    }

    /**
     * Set cumul_interets
     *
     * @param float $cumulInterets
     */
    public function setCumulInterets($cumulInterets): static
    {
        $this->cumul_interets = $cumulInterets;

        return $this;
    }

    /**
     * Get cumul_interets
     *
     * @return float
     */
    public function getCumulInterets()
    {
        return $this->cumul_interets;
    }

    /**
     * Set cumul_impots
     *
     * @param float $cumulImpots
     */
    public function setCumulImpots($cumulImpots): static
    {
        $this->cumul_impots = $cumulImpots;

        return $this;
    }

    /**
     * Get cumul_impots
     *
     * @return float
     */
    public function getCumulImpots()
    {
        return $this->cumul_impots;
    }

    /**
     * Set cumul_amortissement
     *
     * @param float $cumulAmortissement
     */
    public function setCumulAmortissement($cumulAmortissement): static
    {
        $this->cumul_amortissement = $cumulAmortissement;

        return $this;
    }

    /**
     * Get cumul_amortissement
     *
     * @return float
     */
    public function getCumulAmortissement()
    {
        return $this->cumul_amortissement;
    }

    /**
     * Set cumul_ca
     *
     * @param float $cumulCa
     */
    public function setCumulCa($cumulCa): static
    {
        $this->cumul_ca = $cumulCa;

        return $this;
    }

    /**
     * Get cumul_ca
     *
     * @return float
     */
    public function getCumulCa()
    {
        return $this->cumul_ca;
    }

    /**
     * Set total_charge
     *
     * @param float $totalCharge
     */
    public function setTotalCharge($totalCharge): static
    {
        $this->total_charge = $totalCharge;

        return $this;
    }

    /**
     * Get total_charge
     *
     * @return float
     */
    public function getTotalCharge()
    {
        return $this->total_charge;
    }

    /**
     * Set total_produit
     *
     * @param float $totalProduit
     */
    public function setTotalProduit($totalProduit): static
    {
        $this->total_produit = $totalProduit;

        return $this;
    }

    /**
     * Get total_produit
     *
     * @return float
     */
    public function getTotalProduit()
    {
        return $this->total_produit;
    }

    /**
     * Set tresorerie_decaissement
     *
     * @param float $tresorerieDecaissement
     */
    public function setTresorerieDecaissement($tresorerieDecaissement): static
    {
        $this->tresorerie_decaissement = $tresorerieDecaissement;

        return $this;
    }

    /**
     * Get tresorerie_decaissement
     *
     * @return float
     */
    public function getTresorerieDecaissement()
    {
        return $this->tresorerie_decaissement;
    }

    /**
     * Set achatMateriel
     *
     * @param float $achatMateriel
     */
    public function setAchatMateriel($achatMateriel): static
    {
        $this->achatMateriel = $achatMateriel;

        return $this;
    }

    /**
     * Get achatMateriel
     *
     * @return float
     */
    public function getAchatMateriel()
    {
        return $this->achatMateriel;
    }

    /**
     * Set materielAmortir
     *
     * @param float $materielAmortir
     */
    public function setMaterielAmortir($materielAmortir): static
    {
        $this->materielAmortir = $materielAmortir;

        return $this;
    }

    /**
     * Get materielAmortir
     *
     * @return float
     */
    public function getMaterielAmortir()
    {
        return $this->materielAmortir;
    }

    /**
     * Set graphCa
     *
     * @param array $graphCa
     */
    public function setGraphCa($graphCa): static
    {
        $this->graphCa = json_encode($graphCa);

        return $this;
    }

    /**
     * Get graphCa
     *
     * @return string|array
     */
    public function getGraphCa()
    {
        return json_decode($this->graphCa);
    }

    /**
     * Set graphNbprojets
     *
     * @param array $graphNbprojets
     */
    public function setGraphNbprojets($graphNbprojets): static
    {
        $this->graphNbprojets = $graphNbprojets;

        return $this;
    }

    /**
     * Get graphNbprojets
     *
     * @return array
     */
    public function getGraphNbprojets()
    {
        return $this->graphNbprojets;
    }

    /**
     * Set graph_Nbsalaries
     *
     * @param array $graphNbsalaries
     */
    public function setGraphNbsalaries($graphNbsalaries): static
    {
        $this->graph_Nbsalaries = $graphNbsalaries;

        return $this;
    }

    /**
     * Get graph_Nbsalaries
     *
     * @return array
     */
    public function getGraphNbsalaries()
    {
        return $this->graph_Nbsalaries;
    }

    /**
     * Set graphResultat
     *
     * @param array $graphResultat
     */
    public function setGraphResultat($graphResultat): static
    {
        $this->graphResultat = $graphResultat;

        return $this;
    }

    /**
     * Get graphResultat
     *
     * @return array
     */
    public function getGraphResultat()
    {
        return $this->graphResultat;
    }

    /**
     * Set couleur
     *
     * @param string $couleur
     */
    public function setCouleur($couleur): static
    {
        $this->couleur = $couleur;

        return $this;
    }

    /**
     * Get couleur
     *
     * @return string
     */
    public function getCouleur()
    {
        return $this->couleur;
    }

    /**
     * Set log
     */
    public function setLog(string $log): static
    {
        $this->log .= $log;

        return $this;
    }

    /**
     * Get log
     *
     * @return string
     */
    public function getLog()
    {
        return $this->log;
    }

    /**
     * Set materielLoue
     *
     * @param float $materielLoue
     */
    public function setMaterielLoue($materielLoue): static
    {
        $this->materielLoue = $materielLoue;

        return $this;
    }

    /**
     * Get materielLoue
     *
     * @return float
     */
    public function getMaterielLoue()
    {
        return $this->materielLoue;
    }

    public function effaceLog(): void
    {
        $this->log = '';
    }

    /**
     * @return Collection|MedailleEquipe[]
     */
    public function getMedailles(): Collection
    {
        return $this->medailles;
    }

    public function addMedaille(MedailleEquipe $medaille): self
    {
        if (!$this->medailles->contains($medaille)) {
            $this->medailles[] = $medaille;
            $medaille->setEquipe($this);
        }

        return $this;
    }

    public function removeMedaille(MedailleEquipe $medaille): self
    {
        if ($this->medailles->contains($medaille)) {
            $this->medailles->removeElement($medaille);
            // set the owning side to null (unless already changed)
            if ($medaille->getEquipe() === $this) {
                $medaille->setEquipe(null);
            }
        }

        return $this;
    }
}
