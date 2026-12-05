<?php
namespace App\MesClasses;

use App\Entity\Equipe;
use App\Entity\EquipeRole;
use App\Entity\Game;
use App\Entity\NecessiterRole;
use App\Entity\Penalite;
use App\Entity\Recurrente;
use App\Entity\RecurrenteRole;
use App\Entity\Role;
use App\Entity\UtiliserRole;
use App\Entity\Proposition;
use App\Repository\EquipeRoleRepository;
use App\Repository\NecessiterRoleRepository;
use App\Repository\PropositionRepository;
use App\Repository\RecurrenteRepository;
use App\Repository\RoleRepository;
use App\Repository\UtiliserRoleRepository;
use Doctrine\ORM\EntityManagerInterface;


/**
 * Created by PhpStorm.
 * User: D.ANNEBICQUE
 * Date: 14/01/2016
 * Time: 17:54
 */
class MyEquipe
{

    /** @var  Equipe */
    protected $equipe;

    protected $nbEmployes;

    protected $log = ''; //connection à la BDD

    /** @var  Game $game */
    protected $game; //le jeu

    /* Nouvelles variables */
    protected $necessiterRoles; //Besoin en rôle par offre
    protected $utiliserRoles; //Réalisé en rôle par offre

    /** @var  Proposition */
    protected $propositions; //liste de toutes les propositions de l'équipe
    protected $roles; //rôles de la partie
    protected $equipeRoles; //rôles dispo dans l'équipe
    protected $ur;
    protected $recurrentes;

    /** @var Penalite[] pénalités du mois de l'équipe en cours de calcul (journal pour le maître) */
    protected array $penalites = [];

    protected $projetEnCours = 0;
    protected $projetsFinis = 0;


    public function __construct(protected EntityManagerInterface $em,
    protected RecurrenteRepository $recurrenteRepository,
    protected PropositionRepository $propositionRepository,
    protected RoleRepository $roleRepository,
    protected NecessiterRoleRepository $necessiterRoleRepository,
    protected EquipeRoleRepository $equipeRoleRepository,
    protected UtiliserRoleRepository $utiliserRoleRepository)
    {
    }

    /**
     * Échappe une valeur saisie (nom d'équipe, titre d'offre…) avant de l'insérer
     * dans le journal, qui est affiché en HTML brut côté maître.
     */
    private function e(?string $valeur): string
    {
        return htmlspecialchars((string) $valeur, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
    }

    public function lancerCalcul(Game $game): void
    {
        $this->game = $game;

        $this->calcul22();
    }

    private function calculRecurrente(): void
    {
        $this->recurrentes['montant'] = 0;

        /** @var Role $role */
        foreach ($this->roles as $role)
        {
            $this->recurrentes[$role->getId()] = 0;
        }

        $r = $this->recurrenteRepository->findBy(array('game' => $this->game->getId()));
        foreach ($r as $re)
        {
            $this->recurrentes['montant'] += $re->getPrix();

            /** @var RecurrenteRole $rol */
            foreach ($re->getRoles() as $rol)
            {
                $this->recurrentes[$rol->getRole()->getId()] += $rol->getNbjour();
            }
        }
    }

    public function calcul22(): void
    {
        $this->init(); //initialisation des tableaux
        $this->calculRecurrente();
        $this->penalites = [];
        $periode = (int) $this->game->getPeriode();

        $this->log = '<br />----equipe-----'.$this->e($this->equipe->getNom()).' ------ <br />'.'periode '.$this->game->getPeriode().';<br />';

        // Compte le nombre de jour prévu par proposition et par rôles
        /** @var Proposition $p */
        foreach ($this->propositions as $p)
        {
            /** @var UtiliserRole $r */
            foreach ($p->getUtiliseRoles() as $r)
            {
                $this->equipeRoles[$r->getRole()->getId()]['total'] += $r->getNbjourtravailprevu();
            }
        }

        //*****************************************************************
        // Calcul des pénalités sur les embauches
        //*****************************************************************

        $nbCDDTotal = 0; //nombre employé CDD total
        $nbTotalFreePenalite = 0; //Pénalité nécessaires pour répondre au planning
        $penaliteFreelance = 0;

        /** @var  Role $role */
        foreach ($this->roles as $role)
        {
            //Nombre de jours disponible sur une période, par rôle
            $this->equipeRoles[$role->getId()]['totalJourCDD'] = ($this->equipeRoles[$role->getId()]['role']->getNbCDD()+$this->equipeRoles[$role->getId()]['role']->getNbEmbaucheCDD())*$this->game->getNbJourMois();
            $this->log .= 'Nombre de jours disponibles pour les CDD : '.$this->e($role->getLibelle()).' '.$this->equipeRoles[$role->getId()]['totalJourCDD'].' jours<br>';

            //Calcul du nouvel effectif en CDD
            $this->equipeRoles[$role->getId()]['totalCDD'] = ($this->equipeRoles[$role->getId()]['role']->getNbCDD()+$this->equipeRoles[$role->getId()]['role']->getNbEmbaucheCDD());

            /* ### debut sauvegarde role par equipe */
            $this->equipeRoles[$role->getId()]['role']->setNbCDD($this->equipeRoles[$role->getId()]['totalCDD']);
            $this->equipeRoles[$role->getId()]['role']->setNbEmbaucheCDD(0);
            $this->em->persist($this->equipeRoles[$role->getId()]['role']);
            /* ### fin sauvegarde role/equipe */

            $this->equipeRoles[$role->getId()]['totalJourDispo'] = $this->equipeRoles[$role->getId()]['totalJourCDD']+$this->equipeRoles[$role->getId()]['freelance'] - $this->recurrentes[$role->getId()];
            $this->log .= 'Nombre de jours disponibles pour les CDD + freelance - Récurrentes : '.$this->e($role->getLibelle()).' '.$this->equipeRoles[$role->getId()]['totalJourDispo'].' jours<br>';

            $nbCDDTotal += $this->equipeRoles[$role->getId()]['totalCDD']; //sauvegarde du nombre d'employé sans distinction de rôle


            if ($this->equipeRoles[$role->getId()]['total'] > $this->equipeRoles[$role->getId()]['totalJourDispo'])
            {
                //trop de prevision par rapport aux employés disponibles
                $this->log .= 'Trop de jours plannifiés par rapport aux effectifs de '.$this->e($role->getLibelle()).'. Prévu :'.$this->equipeRoles[$role->getId()]['total'].'. Possible : '.$this->equipeRoles[$role->getId()]['totalJourDispo'].'<br />';

                $this->equipeRoles[$role->getId()]['nbfree_penalite'] = ($this->equipeRoles[$role->getId()]['total']-$this->equipeRoles[$role->getId()]['totalJourDispo']);
                $this->log .= 'Embauche de '.$this->equipeRoles[$role->getId()]['nbfree_penalite'].' freelance(s) pour '.$this->e($role->getLibelle()).'<br />';
                $nbTotalFreePenalite += $this->equipeRoles[$role->getId()]['nbfree_penalite'];

                // Journal : l'équipe a affecté plus de jours que ses effectifs n'en permettent
                $joursEnTrop = (int) $this->equipeRoles[$role->getId()]['nbfree_penalite'];
                $this->penalites[] = (new Penalite($this->equipe, $periode, Penalite::PLANNING))
                    ->setRole((string) $role->getLibelle())
                    ->setQuantite($joursEnTrop)
                    ->setCoutImpose($joursEnTrop * (float) $role->getSalaireFreelance())
                    ->setDetails([
                        'prevu' => (int) $this->equipeRoles[$role->getId()]['total'],
                        'possible' => (int) $this->equipeRoles[$role->getId()]['totalJourDispo'],
                        'cdd' => (int) $this->equipeRoles[$role->getId()]['totalCDD'],
                        'joursParSalarie' => (int) $this->game->getNbJourMois(),
                        'freelancesPrevus' => (int) $this->equipeRoles[$role->getId()]['freelance'],
                        'recurrentes' => (int) $this->recurrentes[$role->getId()],
                        'tarifFreelance' => (float) $role->getSalaireFreelance(),
                    ]);
            } else
            {
                $this->log .= 'Jours plannifiés par rapport aux effectifs de '.$this->e($role->getLibelle()).'. Prévu :'.$this->equipeRoles[$role->getId()]['total'].'. Possible : '.$this->equipeRoles[$role->getId()]['totalJourDispo'].'<br />';
            }
        } //fin calcul sur les possibiltiés et le planning

        if ($nbTotalFreePenalite > 0)
        {
            $penaliteFreelance = $this->game->getPenaliteFreelance(); //todo: a verifier
            $this->log .= '<br> pénalité de '.$penaliteFreelance.' € : manque de '.$nbTotalFreePenalite.' jour(s) de freelance par rapport aux affectations<br>';
        }

        // Calcul des pénalités sur les matériels (ordi...)

        $penaliteMateriel = 0;
        //si on doit prendre des ordis en plus on facture !
        //on vérifie le materiel
        $nbMateriel = $this->equipe->getMateriel()+$this->equipe->getMaterielLoue()+$this->equipe->getAchatMateriel();

        //les nouvelles recrues + anciennes
        if ($nbMateriel < $nbCDDTotal)
        {
            $nbMaterielManque = ($nbCDDTotal-$nbMateriel);
            $this->log .='<br /> Manque '. $nbMaterielManque.' matériels<br />';

            $penaliteMateriel = $this->game->getPenaliteMachine(); //prise en compte d'une pénalité
            $this->penalites[] = (new Penalite($this->equipe, $periode, Penalite::MATERIEL))
                ->setQuantite((int) $nbMaterielManque)
                ->setCoutImpose($nbMaterielManque * (float) $this->game->getLocationMateriel())
                ->setForfait((float) $penaliteMateriel)
                ->setDetails([
                    'salaries' => (int) $nbCDDTotal,
                    'materiel' => (int) $nbMateriel,
                    'tarifLocation' => (float) $this->game->getLocationMateriel(),
                ]);
            $this->equipe->setMaterielLoue($nbMateriel+$nbMaterielManque-$this->equipe->getMateriel()); //sauvegarde du matériel avec les achats supplémentaires éventuels. il faudra calculer le prix sur ce chiffre
            $this->equipe->setAchatMateriel(0); //remise à 0 des prévisions d'achahts
        } else
        {
            $this->equipe->setMaterielLoue($nbMateriel - $this->equipe->getMateriel()); //sauvegarde du matériel avec les achats supplémentaires éventuels. il faudra calculer le prix sur ce chiffre
        }

        $this->log .='<br /> Location de matériel '. $this->equipe->getMaterielLoue().'<br />';

        //Calcul penalité sur la surface
        $penaliteSurface = 0;

        //vérifier si le nombre total de CDD est compris dans la surface selectionnée
        if ($this->equipe->getSurface() !== null && $nbCDDTotal > $this->equipe->getSurface()->getCapaciteMaximal())
        {
            $penaliteSurface = $this->game->getPenaliteSurface(); //pénalité en cas de surface trop petite
            $this->penalites[] = (new Penalite($this->equipe, $periode, Penalite::SURFACE))
                ->setQuantite((int) ($nbCDDTotal - $this->equipe->getSurface()->getCapaciteMaximal()))
                ->setForfait((float) $penaliteSurface)
                ->setDetails([
                    'salaries' => (int) $nbCDDTotal,
                    'capacite' => (int) $this->equipe->getSurface()->getCapaciteMaximal(),
                    'locaux' => (string) $this->equipe->getSurface()->getLibelle(),
                ]);
        }

        $this->log .= 'pénalité matériel insuffisant pour les CDD : '.$penaliteMateriel.' € ('.$nbCDDTotal.' nécessaires pour '.$nbMateriel.' dispo. les machines manquantes seront facturées)<br />';
        $this->log .= 'pénalité surface: '.$penaliteSurface.'<br />';

        //*****************************************************************
        //vérification de l'état des projets
        //*****************************************************************

        $totvente = 0; //pour les créances
        $totca = 0; //le CA
        $totencaissement = 0;  //encaissement, initialisé avec les tâches récurrentes

        // pour chaque proposition de l'équipe
        /** @var Proposition $proposition */
        foreach ($this->propositions as $proposition)
        {
            $this->log .= '--- Proposition: '.$this->e($proposition->getOffre()?->getTitre()).'<br />';
            $totvente += 2/3*$proposition->getPrix(); //créance
            $dl = $proposition->getPeriode()+$proposition->getOffre()?->getDeadline()-1; //todo: période + deadline - 1

            //on parcours chaque proposition et on vérifie des choses + calculs
            foreach ($this->roles as $role)
            {
                $this->log .= '['.$this->utiliserRoles[$proposition->getId()][$role->getId()]['ur']->getId().'-'.$this->utiliserRoles[$proposition->getId()][$role->getId()]['ur']->getNbfait().'-'.$this->utiliserRoles[$proposition->getId()][$role->getId()]['ur']->getNbjourtravailprevu().'] ';

                $this->utiliserRoles[$proposition->getId()][$role->getId()]['fait'] = $this->utiliserRoles[$proposition->getId()][$role->getId()]['ur']->getNbfait() + $this->utiliserRoles[$proposition->getId()][$role->getId()]['ur']->getNbjourtravailprevu();

                $this->utiliserRoles[$proposition->getId()][$role->getId()]['necessiter'] = $this->necessiterRoles[$proposition->getOffre()->getId()][$role->getId()]->getNb();

                $this->utiliserRoles[$proposition->getId()][$role->getId()]['ecart'] = $this->utiliserRoles[$proposition->getId()][$role->getId()]['necessiter']-$this->utiliserRoles[$proposition->getId()][$role->getId()]['fait'];

                // sauvegarde
                $this->utiliserRoles[$proposition->getId()][$role->getId()]['ur']->setNbfait($this->utiliserRoles[$proposition->getId()][$role->getId()]['fait']);
                $this->utiliserRoles[$proposition->getId()][$role->getId()]['ur']->setNbjourtravailprevu(0);
                $this->em->persist($this->utiliserRoles[$proposition->getId()][$role->getId()]['ur']);

                $this->log .= ' Fait pour '.$this->e($role->getLibelle()).' : '.$this->utiliserRoles[$proposition->getId()][$role->getId()]['ur']->getNbfait().' sur '.$this->utiliserRoles[$proposition->getId()][$role->getId()]['necessiter'].' necessaires<br />';

            }

            //on reboucle une fois encore sur les rôles...
            //deux cas de figure si deadline atteinte on doit vérifier que le projet est fini. Sinon on ajoute juste...
            // ** Cas 1 le projet est terminé, cas 2 c'est bon, on continu
            if ($this->game->getPeriode() == $dl)
            {
                $this->log .= '<br />#### dernière période sur le projet: '.$this->e($proposition->getOffre()->getTitre()).'<br />';

                //c'est la dernière période il faut que tous les besoins soient complets

                //$penaliteFreelance = 0;

                /** @var Role $role */
                foreach ($this->roles as $role)
                {

                    if ($this->utiliserRoles[$proposition->getId()][$role->getId()]['ecart'] > 0)
                    {
                        //manque pour finir le projet et obligation de le finir sur cette période
                        $this->equipeRoles[$role->getId()]['nbfree_penalite'] += $this->utiliserRoles[$proposition->getId()][$role->getId()]['ecart'];
                        $penaliteFreelance = $this->game->getPenaliteFreelance();

                        // Journal : projet à rendre ce mois-ci, terminé d'office avec des freelances
                        $manque = (int) $this->utiliserRoles[$proposition->getId()][$role->getId()]['ecart'];
                        $necessaire = (int) $this->utiliserRoles[$proposition->getId()][$role->getId()]['necessiter'];
                        $this->penalites[] = (new Penalite($this->equipe, $periode, Penalite::PROJET))
                            ->setRole((string) $role->getLibelle())
                            ->setProjet((string) $proposition->getOffre()->getTitre())
                            ->setQuantite($manque)
                            ->setCoutImpose($manque * (float) $role->getSalaireFreelance())
                            ->setDetails([
                                'necessaire' => $necessaire,
                                'fait' => $necessaire - $manque,
                                'debut' => (int) $proposition->getPeriode(),
                                'echeance' => (int) $dl,
                                'tarifFreelance' => (float) $role->getSalaireFreelance(),
                            ]);
                        $this->log .= 'penalite pour surdeclaration des ressources(plus d\'utilisation de ressources que de ressource réelle) ou pour manque de '.$this->e($role->getLibelle()).' pour finir ce projet ('.$penaliteFreelance.' euro) <br/>';

                        $this->log .= 'cout des '.$this->e($role->getLibelle()).' free imposés pour finir le projet dans les temps ('.$this->utiliserRoles[$proposition->getId()][$role->getId()]['ecart'].' * '.$role->getSalaireFreelance().' euro)<br />';
                    }

                    //forcément tous les jours sont réalisés
                    $this->utiliserRoles[$proposition->getId()][$role->getId()]['fait'] = $this->utiliserRoles[$proposition->getId()][$role->getId()]['necessiter'];

                    // ### sauvegarde
                    $this->utiliserRoles[$proposition->getId()][$role->getId()]['ur']->setNbfait($this->utiliserRoles[$proposition->getId()][$role->getId()]['fait']);
                    $this->utiliserRoles[$proposition->getId()][$role->getId()]['ur']->setNbjourtravailprevu(0);
                    $this->em->persist($this->utiliserRoles[$proposition->getId()][$role->getId()]['ur']);

                    $this->log .= 'Pour le rôle  '.$this->e($role->getLibelle()).' dans ce projet => '.$this->utiliserRoles[$proposition->getId()][$role->getId()]['ur']->getNbfait().' jours fait <br/>';
                }
            }

            if ($proposition->getPeriode() == $this->game->getPeriode())
            {
                $totca += $proposition->getPrix();
            }

            // ** Calcul des recettes sur les projets
            if ($proposition->getOffre()->getDeadline() == 1 && $this->game->getPeriode() == $proposition->getPeriode())
            {
                //on calcul le montant restant à payer
                $totencaissement += 1/3*$proposition->getPrix();
                $this->log .='<br > Projet sur une période, encaissement de 1/3 de '.$proposition->getPrix().'</br>';
            } elseif ($this->game->getPeriode() == $dl+1) //proposition terminée + 1 période on paye
            {
                $totencaissement += 2/3*$proposition->getPrix(); //encaissement de la partie finale
                $totvente -= 2/3*$proposition->getPrix(); //on retire des créances
                $this->log .='<br > Projet terminé depuis une période, encaissement de 2/3 de '.$proposition->getPrix().'</br>';
            } elseif ($this->game->getPeriode() == $proposition->getPeriode())//periode 1 du projet
            {
                //on calcul le 1/3 du montant du projet
                // $totvente+=2/3*$equipe_prop->prix;
                $totencaissement += 1/3*$proposition->getPrix();
                $this->log .='<br > Première période d\'un projet sur plus d\'une période, encaissement de 1/3 de '.$proposition->getPrix().'</br>';
            } elseif ($this->game->getPeriode() > $dl+1) //encore du temps pour terminer
            {
                $totvente -= 2/3*$proposition->getPrix(); //on retire des créances
            }


        }

        // La pénalité forfaitaire « freelance » n'est facturée qu'une fois par mois, même s'il y a
        // plusieurs dépassements : on l'attache à la première intervention du journal
        if ($penaliteFreelance > 0) {
            foreach ($this->penalites as $p) {
                if (in_array($p->getType(), [Penalite::PLANNING, Penalite::PROJET], true)) {
                    $p->setForfait((float) $penaliteFreelance);
                    $p->setDetails($p->getDetails() + ['forfaitUniqueDuMois' => true]);
                    break;
                }
            }
        }

        //*****************************************************************
        //Calculs financiers
        //*****************************************************************
        $this->log .= '<br />***************************************************<br />';

        // salaires
        $totalsalairebrut = 0;
        $totalsalairefreelance = 0;

        //nb total des freelances (prevu + penalité)
        /** @var Role $roles */
        foreach ($this->roles as $role)
        {
            $this->equipeRoles[$role->getId()]['nbtotalfree'] = $this->equipeRoles[$role->getId()]['nbfree_penalite']+$this->equipeRoles[$role->getId()]['freelance'];
            $totalsalairebrut += $this->equipeRoles[$role->getId()]['totalCDD']*$role->getSalaireCDD();
            $totalsalairefreelance += $this->equipeRoles[$role->getId()]['nbtotalfree']*$role->getSalaireFreelance();
            $this->log .= '<br />Roles : '.$this->e($role->getLibelle()).' nb CDD : '.$this->equipeRoles[$role->getId()]['totalCDD'].', nb Freelance :'.$this->equipeRoles[$role->getId()]['nbtotalfree'].'<br />';
            $this->equipeRoles[$role->getId()]['role']->setNbEmbaucheFreelance(0);
            $this->em->persist($this->equipeRoles[$role->getId()]['role']);
        }
        $amortissement = ($this->game->getInitActifMateriel()/2)/12;
        $materiel = ($this->equipe->getMaterielLoue())*$this->game->getLocationMateriel();
        $materielamortir = $this->game->getInitActifMateriel()  - $this->equipe->getCumulAmortissement() - $amortissement;

        $totalsalairenet = $totalsalairebrut * (1-$this->game->getCoeffChargeSalaire());
        $chargepat = $totalsalairebrut * $this->game->getCoeffChargePat();
        $this->log .= '<br />Charges patronnales : '.$chargepat.' pour :'.$totalsalairebrut.' € de salaires<br />';

        $chargesalarial = $totalsalairebrut - $totalsalairenet;
        $this->log .= '<br />charges salariales pour : '.$nbCDDTotal.' employés :'.$chargesalarial.' €<br />';

        $dettesfiscales = $chargepat+$chargesalarial;

        $printca = $this->recurrentes['montant'];
        $ca = $printca+$totca;
        $capitalsocial = $this->equipe->getPassifCapital();

        $creance = $totvente;
        $dettesfinancieres = 0;

        if ($this->equipe->getSurface() === null)
        {
            $surface = $this->game->getPenaliteSurface() * 10; //a définir la bonne surface
            $penaliteSurface = $this->game->getPenaliteSurface();
            $this->penalites[] = (new Penalite($this->equipe, $periode, Penalite::SANS_SURFACE))
                ->setCoutImpose((float) $surface)
                ->setForfait((float) $penaliteSurface)
                ->setDetails(['salaries' => (int) $nbCDDTotal]);
            $this->log .= 'Pénalité surface car non selectionné :'.$surface;
        } else
        {
            $surface = $this->equipe->getSurface()->getTarif();
            $this->log .= 'Loyer : '.$surface.' €<br />';
        }

        $charges = $surface+ ($nbCDDTotal*$this->game->getCoeffElectricite()) + ($nbCDDTotal*$this->game->getCoeffTelephonie()) + ($nbCDDTotal*$this->game->getCoeffDeplacement()) + ($nbCDDTotal*$this->game->getCoeffAutres());

        $this->log .= 'charges : '.$charges.' €<br />';

        $dettesfournisseurs = $charges;

        $chargepersonnel = $totalsalairebrut+$chargepat;
        $impot = $this->game->getMontantImpot(); //??
        $soldeini = $this->equipe->getTresorerieSoldeFinal(); //le final du précédent
        $encaissement = $printca+$totencaissement;

        $this->log .= 'solde precedent: '.$this->equipe->getTresorerieSoldeFinal().'<br />';

        $interet = 0;

        if ($this->equipe->getTresorerieSoldeFinal() < 0)
        {
            $interet = (abs($this->equipe->getTresorerieSoldeFinal())*$this->game->getTauxdecouvert())/12;
        }

        $this->log .= 'interet :'.$interet.'<br />';

        $decaissement = $impot+$totalsalairenet+$materiel+$totalsalairefreelance+$interet+$this->equipe->getPassifDetteFournisseurs()+$this->equipe->getPassifDetteFiscales()+$penaliteFreelance+$penaliteSurface+$penaliteMateriel ;
        $soldefinal = $soldeini+$encaissement-$decaissement;

        //$decouvert=($this->equipe->soldeprec+$this->equipe->$soldefinal)/2;
        $totalactif = $materielamortir+$soldefinal+$creance;
        $totalpassif = $capitalsocial+$dettesfiscales+$dettesfournisseurs;
        $resultatactifpassif = $totalactif-$totalpassif;
        $totalpassif += $resultatactifpassif;

        if ($soldefinal < 0)
        {
            $disponibilites = 0; //pas de dispo si résultat négatif
            $dettes = abs($soldefinal);
            $totalactif += $dettes; //on retire les dispo
            $totalpassif += $dettes; //on ajoute les dettes
        } else
        {
            $dettes = 0;
            $disponibilites = $soldefinal;
        }
        $cumul_charge = $this->equipe->getCumulCharge()+$charges;
        $cumul_location = $this->equipe->getCumulLocation()+$materiel;
        $cumul_personnel = $this->equipe->getCumulPersonnel()+$chargepersonnel;
        $cumul_freelance = $this->equipe->getCumulFreelance()+$totalsalairefreelance+$penaliteFreelance+$penaliteSurface+$penaliteMateriel;
        $cumul_interets = $this->equipe->getCumulInterets()+$interet;
        $cumul_impots = $this->equipe->getCumulImpots()+$impot;
        $cumul_amortissement = $this->equipe->getCumulAmortissement()+$amortissement;
        $cumul_ca = $this->equipe->getCumulCa()+$ca;
        $totalcharge = $cumul_amortissement+$cumul_charge+$cumul_personnel+$cumul_interets+$cumul_impots+$cumul_freelance+$cumul_location;
        $totalproduit = $cumul_ca;

        // ### sauvegarde des chiffres
        $this->equipe->setProduitCa($ca);
         //$this->equipe->setTresorerie(); //??	Ne sert pas	La trésorerie est déterminée grâce aux 4 variables en bleu
         $this->equipe->setActifMateriel($materielamortir);
         $this->equipe->setActifCreance($creance);
         $this->equipe->setActifDispo($disponibilites);
         $this->equipe->setActifTotal($totalactif);
         //$this->equipe->setPassifCapital($capitalsocial); //??	15000	C'est ce qui est apporté par les associés au départ 	ne change pas durant tout le jeu
         $this->equipe->setPassifResultat($resultatactifpassif); // Comment on calcul		Ou résultat (bénéfice si +, perte si négatif) très utile ; différence entre actif et passif / différence entre produits et charges
         $this->equipe->setPassifDetteFinanciere($dettesfinancieres);
         $this->equipe->setPassifDetteFournisseurs($dettesfournisseurs);
         $this->equipe->setPassifDecouvert($dettes); //??	Utile	Quand le solde de trésorerie est négatif
         $this->equipe->setPassifTotal($totalpassif);
         $this->equipe->setChargesCourantes($charges);

        $loyer = $this->equipe->getSurface() !== null ? $this->equipe->getSurface()->getTarif() : 700;

         $this->equipe->setChargesLocation($loyer); //700	charges mensuelles	1 à 4 salariés	700 €	5 à 8 salariés	900 €	9 à 12 salariés	1 100 €	Plus de 12 salariés	1 500 €
         $this->equipe->setChargesPersonnel($chargepersonnel);
         $this->equipe->setChargesFreelances($totalsalairefreelance+$penaliteFreelance+$penaliteSurface+$penaliteMateriel);		//charges mensuelles le salaire ? on calculait pas de charge pour un freelance jusque là
         $this->equipe->setChargesImpot($impot);
         $this->equipe->setChargesAmortissements($amortissement);
         $this->equipe->setChargesInteret($interet);	//pas encore utilisé
         $this->equipe->setTresorerieSoldeInitial($soldeini);
         $this->equipe->setTresorerieEncaissement($encaissement);
         $this->equipe->setTresorerieSoldeFinal($soldefinal);
         $this->equipe->setPassifDetteFiscales($dettesfiscales);
         $this->equipe->setCumulCharge($cumul_charge);
         $this->equipe->setCumulLocation($cumul_location);
         $this->equipe->setCumulPersonnel($cumul_personnel);
         $this->equipe->setCumulFreelance($cumul_freelance);
         $this->equipe->setCumulInterets($cumul_interets);
         $this->equipe->setCumulImpots($cumul_impots);
         $this->equipe->setCumulAmortissement($cumul_amortissement);
         $this->equipe->setCumulCa($cumul_ca);
         $this->equipe->setTotalCharge($totalcharge);
         $this->equipe->setTotalProduit($totalproduit);
         $this->equipe->setTresorerieDecaissement($decaissement);
         $this->equipe->setAchatMateriel(0);
         $this->equipe->setLog($this->log);
         //$this->equipe->setMaterielAmortir($materielamortir); //??	utile	Matériel amorti (figure à l'actif) différence entre achatmatériel et cumulamortissement

        // sauvegarde graphs
        $t = json_decode($this->equipe->getGraphCa());
        $t[] = $cumul_ca;
        $this->equipe->setGraphCa(json_encode($t));

        $t = json_decode($this->equipe->getGraphNbprojets());
        $t[] = count($this->propositionRepository->findBy(array('equipe' => $this->equipe->getId(), 'etatproposition' => 'V')));
        $this->equipe->setGraphNbprojets(json_encode($t));

        $t = json_decode($this->equipe->getGraphNbsalaries());
        $t[] = $nbCDDTotal;
        $this->equipe->setGraphNbsalaries(json_encode($t));

        $t = json_decode($this->equipe->getGraphResultat());
        $t[] = $resultatactifpassif;
        $this->equipe->setGraphResultat(json_encode($t));

        // ### Sauvegarde des données équipes
        $this->em->persist($this->equipe);
        foreach ($this->penalites as $p) {
            $this->em->persist($p);
        }
        $this->em->flush();

    }

    /**
     * Récupération des données nécessaires, relatives à l'équipe
     */
    private function init(): void
    {

        //initialisation des données
        $this->roles = $this->roleRepository->findBy(array('game' => $this->game->getId()));
        $this->propositions = $this->propositionRepository->findBy(array('equipe' => $this->equipe->getId(), 'etatproposition' => 'V', 'decline' => 1));

        $nr = $this->necessiterRoleRepository->findGame($this->game->getId());

        // Les besoins pour chaque offre en terme de rôle [idOffre][idRole]
        foreach ($nr as $n)
        {
            $this->necessiterRoles[$n->getOffre()->getId()][$n->getRole()->getId()] = $n;
        }

        $nr = $this->utiliserRoleRepository->findGame($this->game->getId());

        // Travail effectué pour chaque offre en terme de rôle [idOffre][idRole]

        /** @var UtiliserRole $n */
        foreach ($nr as $n)
        {
            $this->ur[$n->getId()] = $n;
            $this->utiliserRoles[$n->getProposition()->getId()][$n->getRole()->getId()]['ur'] = $n;
            $this->utiliserRoles[$n->getProposition()->getId()][$n->getRole()->getId()]['fait'] = 0;
            $this->utiliserRoles[$n->getProposition()->getId()][$n->getRole()->getId()]['necessiter'] = 0;
        }

        $nr = $this->equipeRoleRepository->findBy(array('equipe' => $this->equipe->getId()));

        // Rôles disponibles dans l'équipe
        /** @var EquipeRole $n */
        foreach ($nr as $n)
        {
            $this->equipeRoles[$n->getRole()->getId()]['role'] = $n;
            $this->equipeRoles[$n->getRole()->getId()]['freelance'] = $n->getNbEmbaucheFreelance();

            //on parcours toutes les propositions et on comptabilise le nb de jour pour chaque employé
            $this->equipeRoles[$n->getRole()->getId()]['total'] = 0;
            //compteur pour les freelances de pénalité si un projet est terminé, mais qu'il n'a pas eu assez d'employés
            $this->equipeRoles[$n->getRole()->getId()]['nbfree_penalite'] = 0;

            $this->equipeRoles[$n->getRole()->getId()]['totalJourCDD'] = 0; //Nombre de jours disponible sur une période, par rôle

            $this->equipeRoles[$n->getRole()->getId()]['totalCDD'] = 0; //effectif CDD par rôle

            $this->equipeRoles[$n->getRole()->getId()]['totalJourDispo'] = 0;
        }
    }

    /** @return Penalite[] */
    public function getPenalites(): array
    {
        return $this->penalites;
    }

    public function setEquipe(Equipe $equipe): static
    {
        $this->equipe = $equipe;

        return $this;
    }

    public function getNbEmployes(): int|float
    {
        $this->nbEmployes = 0;

        /** @var EquipeRole $role */
        foreach ($this->equipe->getRoles() as $role)
        {
            $this->nbEmployes += $role->getNbCDD();
        }

        return $this->nbEmployes;
    }

    public function getLog()
    {
        return $this->log;
    }

    public function calculPropositions(): void
    {
        $props = $this->propositionRepository->findBy(array('equipe' => $this->equipe->getId(), 'decline' => 1, 'etatproposition' => 'V'));

        $this->projetsFinis = count($props);
        $this->projetEnCours = count($props);

    }

    /**
     * @return int
     */
    public function getProjetEnCours()
    {
        return $this->projetEnCours;
    }

    /**
     * @return int
     */
    public function getProjetsFinis()
    {
        return $this->projetsFinis;
    }

    public function getStats(): array
    {
        $this->getNbEmployes();
        $this->calculPropositions();
        return ['ca' => $this->equipe->getCumulCa(), 'nbemployes' => $this->nbEmployes, 'projets' => $this->projetEnCours, 'projetstotal' => $this->projetsFinis + $this->projetEnCours, 'resultat' =>$this->equipe->getPassifResultat()];
    }


}
