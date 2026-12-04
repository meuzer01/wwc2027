<?php

namespace App\Controller;

use App\Entity\Equipe;
use App\Entity\EquipeRole;
use App\Entity\Game;
use App\Entity\MedailleEquipe;
use App\Entity\NecessiterRole;
use App\Entity\Offre;
use App\Entity\Proposition;
use App\Entity\RecurrenteRole;
use App\Entity\Role;
use App\Entity\UtiliserRole;
use App\MesClasses\MyEquipe;
use App\Repository\CritereRepository;
use App\Repository\EquipeRepository;
use App\Repository\EquipeRoleRepository;
use App\Repository\GameRepository;
use App\Repository\MedailleEquipeRepository;
use App\Repository\MedailleRepository;
use App\Repository\NecessiterRoleRepository;
use App\Repository\OffreRepository;
use App\Repository\PropositionRepository;
use App\Repository\RecurrenteRepository;
use App\Repository\RecurrenteRoleRepository;
use App\Repository\RoleRepository;
use App\Repository\SurfaceRepository;
use App\Repository\UtiliserRoleRepository;
use App\Service\GestionPhases;
use App\Service\HistoriquePartie;
use Doctrine\ORM\EntityManagerInterface;
use Doctrine\ORM\OptimisticLockException;
use Symfony\Component\HttpFoundation\RedirectResponse;
use Symfony\Component\HttpFoundation\RequestStack;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Annotation\Route;
use Sensio\Bundle\FrameworkExtraBundle\Configuration\IsGranted;

/**
 * Class MaitreController
 * @package App\Controller
 */
#[Route(path: '/maitre')]
#[IsGranted('ROLE_MAITRE')]
class MaitreController extends AbstractMaitreController
{
    public function __construct(
        EquipeRepository $equipesRepository,
        GameRepository $gamesRepository,
        RequestStack $session,
        private \Doctrine\ORM\EntityManagerInterface $entityManager
    ) {
        parent::__construct($equipesRepository, $gamesRepository, $session->getSession());
    }

    #[Route(path: '/', name: 'maitre')]
    public function index(HistoriquePartie $historique): \Symfony\Component\HttpFoundation\Response
    {
        $sauvegarde = $historique->derniereSauvegarde($this->gameActif);

        return $this->render('maitre/index.html.twig', [
            'gameActif' => $this->gameActif,
            'equipes'   => $this->equipes,
            // Étape vers laquelle le bouton « retour » ramène (null : pas d'historique)
            'retour'    => $sauvegarde === null ? null : [
                'periode' => $sauvegarde->getPeriode(),
                'phase'   => GestionPhases::LIBELLES[$sauvegarde->getPhase()] ?? $sauvegarde->getPhase(),
                'heure'   => $sauvegarde->getCreeLe()->setTimezone(new \DateTimeZone('Europe/Paris'))->format('H:i'),
            ],
        ]);
    }


    #[Route(path: '/init/game/{game}', name: 'init_game', methods: ['POST'])]
    public function initGame(
        \Symfony\Component\HttpFoundation\Request $request,
        EntityManagerInterface $entityManager,
        SurfaceRepository $surfaceRepository,
        OffreRepository $offreRepository,
        PropositionRepository $propositionRepository,
        MedailleEquipeRepository $medailleEquipeRepository,
        RoleRepository $roleRepository,
        HistoriquePartie $historique,
        Game $game
    ): RedirectResponse {
        if (!$this->isCsrfTokenValid('init_game'.$game->getId(), $request->request->get('_token'))) {
            throw $this->createAccessDeniedException('Jeton CSRF invalide.');
        }

        $surface = $surfaceRepository->findBy(['game' => $game->getId()], ['capaciteMaximal' => 'ASC']);
        $s = $surface[0];
        // init des équipes
        /** @var Equipe $eq */
        foreach ($this->equipes as $eq) {
            $eq->setSurface($s);
            $eq->setMateriel($game->getInitMateriel());
            $eq->setProduitCa(0);
            $eq->setBenefice(0);
            $eq->setTresorerieDecaissement($game->getInitTresorerieDecaissement());
            $eq->setActifMateriel($game->getInitActifMateriel());
            $eq->setActifCreance(0);
            $eq->setActifDispo($game->getInitActifDispo());
            $eq->setActifTotal($game->getInitActifDispo() + $game->getInitTresorerieDecaissement());
            $eq->setPassifCapital($game->getInitActifDispo() + $game->getInitTresorerieDecaissement());
            $eq->setPassifResultat(0);
            $eq->setPassifDetteFinanciere(0);
            $eq->setPassifDetteFournisseurs(0);
            $eq->setPassifDecouvert(0);
            $eq->setPassifTotal($game->getInitActifDispo() + $game->getInitTresorerieDecaissement());
            $eq->setChargesCourantes(0);
            $eq->setChargesLocation(0);
            $eq->setChargesPersonnel(0);
            $eq->setChargesFreelances(0);
            $eq->setChargesImpot(0);
            $eq->setChargesAmortissements(0);
            $eq->setChargesInteret(0);
            $eq->setTresorerieSoldeFinal(9000);
            $eq->setTresorerieEncaissement(0);
            $eq->setTresorerieSoldeInitial(15000);
            $eq->setPassifDetteFiscales(0);
            $eq->setCumulCharge(0);
            $eq->setCumulAmortissement(0);
            $eq->setCumulCa(0);
            $eq->setCumulFreelance(0);
            $eq->setCumulImpots(0);
            $eq->setCumulInterets(0);
            $eq->setCumulLocation(0);
            $eq->setCumulPersonnel(0);
            $eq->setTotalCharge(0);
            $eq->setTotalProduit(0);
            $eq->setMaterielLoue(0);
            $eq->effaceLog();
            $eq->setLog('');

            $t = [0];
            $eq->setGraphResultat(json_encode($t));
            $eq->setGraphCa(json_encode($t));
            $eq->setGraphNbprojets(json_encode($t));
            $t[0] = 3;
            $eq->setGraphNbsalaries(json_encode($t));

            // Équipe créée sans rôles (ex. ajoutée depuis l'administration) : on complète
            $rolesPresents = [];
            foreach ($eq->getRoles() as $r) {
                $rolesPresents[] = $r->getRole()?->getId();
            }
            foreach ($roleRepository->findBy(['game' => $game->getId()]) as $role) {
                if (!in_array($role->getId(), $rolesPresents, true)) {
                    $nouveau = new EquipeRole();
                    $nouveau->setRole($role);
                    $nouveau->setEquipe($eq);
                    $eq->addRole($nouveau);
                    $entityManager->persist($nouveau);
                }
            }

            /** @var EquipeRole $r */
            foreach ($eq->getRoles() as $r) {
                $r->setNbEmbaucheCDD(0);
                $r->setNbCDD(1);
                $r->setNbEmbaucheFreelance(0);
                $r->setNbFreelance(0);
                $entityManager->persist($r);
            }
            $entityManager->persist($eq);
        }
        //todo: effacer la table utiliserRole en fonction de la partie
        // init des offres en masqué
        $offres = $offreRepository->findBy(['game' => $game->getId()]);

        foreach ($offres as $of) {
            $of->setVisible(false);
            $entityManager->persist($of);
        }

        //suppression des propositions et des affectations
        $propositions = $propositionRepository->getGame($game->getId());
        /** @var Proposition $p */
        foreach ($propositions as $p) {
            foreach ($p->getUtiliseRoles() as $u) {
                $entityManager->remove($u);
            }
            $entityManager->remove($p);
        }
        // Médailles des équipes de CETTE partie uniquement (avant : celles de toutes les parties)
        foreach ($this->equipes as $eq) {
            foreach ($medailleEquipeRepository->findBy(['equipe' => $eq->getId()]) as $m) {
                $entityManager->remove($m);
            }
        }

        //init du game
        $game->setPeriode(1);
        $game->setPhase('1a');
        $game->setPause(1);
        $game->demarrerPhase(15);
        $entityManager->persist($game);
        $entityManager->flush();

        // Nouvelle partie : l'historique de l'ancienne n'a plus de sens
        $historique->viderHistorique($game);

        return $this->redirectToRoute('maitre');
    }

    #[Route(path: '/phase1a', name: 'maitre_phase1a', options: ['expose' => true])]
    public function phase1a(OffreRepository $offresRepository): \Symfony\Component\HttpFoundation\Response
    {
        // Affichage seul : le masquage des offres d'un nouveau mois est fait au changement
        // d'étape (GestionPhases), pas ici (un rechargement ne doit rien modifier)
        $offres = $offresRepository->findBy(['game' => $this->gameActif->getId()]);

        return $this->render('maitre/phase1a.html.twig', [
            'offres' => $offres,
        ]);
    }

    /**
     * @throws ORMException
     * @throws OptimisticLockException
     */
    #[Route(path: '/phase1b', name: 'maitre_phase1b', options: ['expose' => true])]
    public function phase1b(OffreRepository $offresRepository, PropositionRepository $propositionsRepository): \Symfony\Component\HttpFoundation\Response
    {

        $offres = $offresRepository->findBy(['game' => $this->gameActif->getId(), 'visible' => true]);
        $propositions = $propositionsRepository->getPropositionsPeriode($this->gameActif->getId(),
            $this->gameActif->getPeriode());
        $t = [];

        /** @var Equipe $equipe */
        foreach ($this->equipes as $equipe) {
            $t[$equipe->getId()] = [];

            /** @var Offre $offre */
            foreach ($offres as $offre) {
                $t[$equipe->getId()][$offre->getId()] = null;
            }
        }

        /** @var Proposition $proposition */
        foreach ($propositions as $proposition) {
            $t[$proposition->getEquipe()->getId()][$proposition->getOffre()->getId()] = $proposition;
        }

        return $this->render('maitre/phase1b.html.twig', [
            'equipes'      => $this->equipes,
            'offres'       => $offres,
            'propositions' => $t,
        ]);
    }

    /**
     *
     * @throws ORMException
     * @throws OptimisticLockException
     */
    #[Route(path: '/phase2a', name: 'maitre_phase2a', options: ['expose' => true])]
    public function phase2a(
        OffreRepository $offresRepository,
        PropositionRepository $propositionsRepository,
        CritereRepository $criteresRepository,
        RoleRepository $rolesRepository,
        NecessiterRoleRepository $necessiterRolesRepository,
        UtiliserRoleRepository $utiliserRolesRepository
    ): \Symfony\Component\HttpFoundation\Response {

        $offres = $offresRepository->findBy(['game' => $this->gameActif->getId(), 'visible' => 1]);
        $propositions = $propositionsRepository->getPropositionsPeriode($this->gameActif->getId(),
            $this->gameActif->getPeriode());
        $criteres = $criteresRepository->findBy(['game' => $this->gameActif->getId()]);
        $roles = $rolesRepository->findBy(['game' => $this->gameActif->getId()]);

        $necessite = $necessiterRolesRepository->findGame($this->gameActif->getId());
        $affecte = $utiliserRolesRepository->findGame($this->gameActif->getId());
        // besoin par offre
        $tnecessiter = [];
        $toffres = [];
        /** @var Offre $offre */
        foreach ($offres as $offre) {
            $toffres[$offre->getId()] = [];
            foreach ($this->equipes as $equipe) {
                $toffres[$offre->getId()][$equipe->getId()] = [];
            }
        }


        /** @var Proposition $proposition */
        foreach ($propositions as $proposition) {
            $toffres[$proposition->getOffre()->getId()][$proposition->getEquipe()->getId()] = $proposition;
            $tnecessiter[$proposition->getId()] = [];
            /** @var Role $role */
            foreach ($roles as $role) {
                $tnecessiter[$proposition->getId()][$role->getId()]['offre'] = 0;
                /** @var Equipe $e */
                foreach ($this->equipes as $e) {
                    $tnecessiter[$proposition->getId()][$role->getId()][$e->getId()] = 0;
                }
            }
        }

        $tnecessiterReel = [];
        /** @var NecessiterRole $n */
        foreach ($necessite as $n) {
            $tnecessiterReel[$n->getOffre()->getId()][$n->getRole()->getId()] = $n->getNb();
        }

        // proposition des equipes
        /** @var UtiliserRole $n */
        foreach ($affecte as $n) {
            $tnecessiter[$n->getProposition()->getId()][$n->getRole()->getId()][$n->getProposition()->getEquipe()->getId()] = $n->getNbestime();
        }

        return $this->render('maitre/phase2a.html.twig', [
            'equipes'       => $this->equipes,
            'offres'        => $offres,
            'criteres'      => $criteres,
            'roles'         => $roles,
            'necessiter'    => $tnecessiter,
            'necessiterRel' => $tnecessiterReel,
            'toffres'       => $toffres
        ]);
    }

    /**
     * @param RecurrenteRepository     $recurrenteRepository
     */
    #[Route(path: '/phase2b', name: 'maitre_phase2b', options: ['expose' => true])]
    public function phase2b(
        RoleRepository $roleRepository,
        PropositionRepository $propositionRepository,
        NecessiterRoleRepository $necessiterRoleRepository,
        UtiliserRoleRepository $utiliserRoleRepository,
        RecurrenteRoleRepository $recurrenteRoleRepository,
        EquipeRoleRepository $equipeRoleRepository,
        SurfaceRepository $surfaceRepository
    ): \Symfony\Component\HttpFoundation\Response {
        $game = $this->gameActif->getId();

        $propositions = $propositionRepository->getGameValide($game);
        $roles = $roleRepository->findBy(['game' => $game]);
        $necessiter = $necessiterRoleRepository->findGame($game);
        $utiliser = $utiliserRoleRepository->findGame($game);
        $equipeRole = $equipeRoleRepository->findGame($game);

        $tRecu = [];
        $trecurrentes = $recurrenteRoleRepository->findGame($game);

        /** @var RecurrenteRole $n */
        foreach ($trecurrentes as $n) {
            $tRecu[$n->getRole()->getId()] = $n->getNbjour();
        }
        $tNecessite = [];

        /** @var NecessiterRole $n */
        foreach ($necessiter as $n) {
            $tNecessite[$n->getOffre()->getId()][$n->getRole()->getId()] = $n->getNb();
        }

        $tUtilise = [];
        $tRolesEquipes = [];

        /** @var UtiliserRole $n */
        foreach ($utiliser as $n) {
            $tUtilise[$n->getProposition()->getEquipe()->getId()][$n->getProposition()->getId()][$n->getRole()->getId()] = $n;
        }

        /** @var EquipeRole $n */
        foreach ($equipeRole as $n) {
            $tRolesEquipes[$n->getEquipe()->getId()][$n->getRole()->getId()] = $n;
        }

        return $this->render('maitre/phase2b.html.twig', [
            'equipes'      => $this->equipes,
            'propositions' => $propositions,
            'roles'        => $roles,
            'necessiter'   => $tNecessite,
            'utiliser'     => $tUtilise,
            'trecurrente'  => $tRecu,
            'gameActif'    => $this->gameActif,
            'rolesEquipes' => $tRolesEquipes,
            'options'      => $surfaceRepository->findBy(['game' => $game]),


        ]);
    }

    #[Route(path: '/phase3', name: 'maitre_phase3', options: ['expose' => true])]
    public function phase3(MedailleEquipeRepository $medailleEquipeRepository): \Symfony\Component\HttpFoundation\Response
    {
        // Affichage seul : le calcul de fin de mois et les médailles sont faits une seule fois,
        // au passage à l'étape 3 (GestionPhases). Recharger cette page ne recalcule plus rien.
        $t = [];
        foreach ($this->equipes as $equipe) {
            $t[$equipe->getId()] = $equipe->getLog();
        }

        $medaillesPeriode = ['ca' => [], 'nbemployes' => [], 'resultat' => [], 'projets' => []];
        $medaillesDuMois = $medailleEquipeRepository->createQueryBuilder('m')
            ->join('m.equipe', 'e')
            ->where('e.game = :game')
            ->andWhere('m.periode = :periode')
            ->setParameter('game', $this->gameActif->getId())
            ->setParameter('periode', $this->gameActif->getPeriode())
            ->getQuery()
            ->getResult();
        foreach ($medaillesDuMois as $medailleEquipe) {
            $medaillesPeriode[$medailleEquipe->getMedaille()->getCle()][] = $medailleEquipe->getEquipe();
        }

        return $this->render('maitre/phase3.html.twig',
            ['log' => $t, 'equipes' => $this->equipes, 'medailles' => $medaillesPeriode]);
    }
}
