<?php

namespace App\Controller;

use App\Entity\NecessiterRole;
use App\Entity\Proposition;
use App\Entity\RecurrenteRole;
use App\Entity\UtiliserRole;
use App\MesClasses\MyEquipe;
use App\Repository\EquipeRepository;
use App\Repository\EquipeRoleRepository;
use App\Repository\GameRepository;
use App\Repository\NecessiterRoleRepository;
use App\Repository\OffreRepository;
use App\Repository\PropositionRepository;
use App\Repository\RecurrenteRepository;
use App\Repository\RecurrenteRoleRepository;
use App\Repository\RoleRepository;
use App\Repository\SurfaceRepository;
use App\Repository\TypeProjetRepository;
use App\Repository\UtiliserRoleRepository;
use Doctrine\ORM\EntityManagerInterface;
use Doctrine\ORM\OptimisticLockException;
use Doctrine\ORM\ORMException;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\RequestStack;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpFoundation\Session\SessionInterface;
use Symfony\Component\Routing\Annotation\Route;
use Sensio\Bundle\FrameworkExtraBundle\Configuration\IsGranted;

/**
 * Class ApiController
 * @package App\Controller
 */
#[Route(path: '/api')]
class ApiController extends AbstractController
{
    public function __construct(
        protected RequestStack $session,
        protected EntityManagerInterface $entityManager
    ){}

    #[Route(path: '/decision', name: 'api_maitre_decison', options: ['expose' => true], methods: ['POST'])]
    #[IsGranted('ROLE_MAITRE')]
    public function apiDecision(PropositionRepository $propositionRepository, Request $request): JsonResponse
    {
        $proposition = $request->request->get('proposition');
        $decision = $request->request->get('decision');

        $p = $propositionRepository->find($proposition);

        if ($decision === 'V' || $decision === 'R') {
            if ($p !== null) {
                $p->setEtatproposition($decision);
                $this->entityManager->persist($p);
                $this->entityManager->flush();

                return $this->json('ok', 200);
            }

            return $this->json('nok', 500);

        }

        return $this->json('nok', 500);

    }

    /**
     *
     * @return Response
     * @throws ORMException
     * @throws OptimisticLockException
     */
    #[Route(path: '/visibilite', name: 'api_maitre_visibilite', options: ['expose' => true], methods: ['POST'])]
    #[IsGranted('ROLE_MAITRE')]
    public function apiVisibilite(
        Request                $request,
        EntityManagerInterface $entityManager,
        RoleRepository         $roleRepository,
        PropositionRepository  $propositionRepository,
        UtiliserRoleRepository $utiliserRoleRepository,
        EquipeRepository       $equipeRepository,
        OffreRepository        $offreRepository
    ): ?Response
    {
        $offre = $request->request->get('offre');
        $visibilite = $request->request->get('visibilite');

        $p = $offreRepository->find($offre);

        if ($p !== null) {
            if ($visibilite === 'A') {
                $p->setVisible(true);
                //créer les propositions pour les équipes
                $equipes = $equipeRepository->findBy(['game' => $p->getGame()->getId()]);
                $roles = $roleRepository->findBy(['game' => $p->getGame()->getId()]);

                foreach ($equipes as $equipe) {
                    $proposition = new Proposition($equipe, $p->getGame()->getPeriode(), $p);
                    $entityManager->persist($proposition);

                    //créer les utilisations de rôle
                    foreach ($roles as $r) {
                        $util = new UtiliserRole($proposition, $r);
                        $entityManager->persist($util);
                    }
                }
            } else {
                $p->setVisible(false);
                // Détruit les propositions du mois POUR CETTE OFFRE seulement (et leurs utilisations
                // de rôle). Avant, toutes les propositions du mois étaient supprimées.
                $propositions = $propositionRepository->getPropositionsPeriode($p->getGame()->getId(),
                    $p->getGame()->getPeriode());
                foreach ($propositions as $pr) {
                    if ($pr->getOffre()?->getId() !== $p->getId()) {
                        continue;
                    }
                    foreach ($pr->getUtiliseRoles() as $u) {
                        $entityManager->remove($u);
                    }
                    $entityManager->remove($pr);
                }
            }

            $entityManager->persist($p);
            $entityManager->flush();

            return new Response('ok', \Symfony\Component\HttpFoundation\Response::HTTP_OK);
        }

        return new Response('nok', \Symfony\Component\HttpFoundation\Response::HTTP_INTERNAL_SERVER_ERROR);
    }


    #[Route(path: '/game_maitre', name: 'api_game_maitre', options: ['expose' => true])]
    #[IsGranted('ROLE_MAITRE')]
    public function apiGameMaitre(
        GameRepository   $gameRepository): JsonResponse
    {
        $game = $gameRepository->find($this->session->getSession()->get('game'));

        if ($game === null) {
            return new JsonResponse(['connexion' => 0], \Symfony\Component\HttpFoundation\Response::HTTP_INTERNAL_SERVER_ERROR);
        }

        $array = [
            'univers' => $game->getNompartie(),
            'periode' => $game->getPeriode(),
            'etape' => $game->getPhase(),
            'timefinal' => $game->getFinPhaseTexte(),
            'fin' => $game->getFinPhaseTimestamp(),
            'maintenant' => time(),
            'pause' => $game->getPause(),
            'banniere' => $game->isBanniere3d(),
            'heure' => (new \DateTime('now', new \DateTimeZone('Europe/Paris')))->format('H:i'),
        ];

        return new JsonResponse($array);
    }


    #[Route(path: '/game', name: 'api_game', options: ['expose' => true])]
    public function apiGame(GameRepository $gameRepository, EquipeRepository $equipeRepository): JsonResponse
    {
        $sequipe = $this->session->getSession()->get('equipe');

        //etat de la partie et équipe
        if (isset($sequipe)) {

            $game = $gameRepository->find($this->session->getSession()->get('game'));
            $equipe = $equipeRepository->find($sequipe);

            if ($game === null || $equipe === null)  {
                return new JsonResponse(['connexion' => 0], \Symfony\Component\HttpFoundation\Response::HTTP_INTERNAL_SERVER_ERROR);
            }


            $array = [
                'univers' => $game->getNompartie(),
                'nom_equipe' => $equipe->getNom(),
                'periode' => $game->getPeriode(),
                'etape' => $game->getPhase(),
                'timefinal' => $game->getFinPhaseTexte(),
                'fin' => $game->getFinPhaseTimestamp(),
                'maintenant' => time(),
                'pause' => $game->getPause(),
                'banniere' => $game->isBanniere3d(),
                'message' => 'pensez à valider vos formulaires',
                'connexion' => 1,
                'heure' => (new \DateTime('now', new \DateTimeZone('Europe/Paris')))->format('H:i'),
            ];
        } else {
            $array = [
                'connexion' => 0,
            ];
        }

        return new JsonResponse($array);
    }

    /**
     *
     * @return JsonResponse
     */
    /**
     * Données de la bannière 3D de l'équipe connectée (voir App\Service\DonneesBanniere).
     */
    #[Route(path: '/donnees-banniere', name: 'api_donnees_banniere', methods: ['GET'])]
    public function apiBanniere(EquipeRepository $equipeRepository, \App\Service\DonneesBanniere $donneesBanniere): JsonResponse
    {
        $equipeId = $this->session->getSession()->get('equipe');
        $equipe = $equipeId === null ? null : $equipeRepository->find($equipeId);
        if ($equipe === null) {
            return $this->json(['erreur' => 'Aucune équipe en session.'], 404);
        }

        return $this->json($donneesBanniere->pour($equipe));
    }

    /**
     * @return JsonResponse
     */
    #[Route(path: '/etat', name: 'api_etat', options: ['expose' => true])]
    public function apiEtat(EquipeRepository $equipeRepository, MyEquipe $seq): ?JsonResponse
    {
        //etat de l'entreprise/equipe
        $sequipe = $this->session->getSession()->get('equipe');

        //etat de la partie et équipe
        if (isset($sequipe)) {
            $equipe = $equipeRepository->find($sequipe);

            $seq->setEquipe($equipe);
            $seq->calculPropositions();


            $totMateriel = $equipe->getMateriel() + $equipe->getMaterielLoue();
            $array = [
                'nb_ordi' => $totMateriel,
                'surface' => 'surface', //$equipe->getSurface()->getLibelle()
                'produit_ca' => number_format($equipe->getCumulCa(), 2, ',', ' '),
                'benefice' => number_format($equipe->getTotalProduit() - $equipe->getTotalCharge(), 2,
                    ',', ' '),
                'nb_employes' => $seq->getNbEmployes(),
                'projets_finis' => $seq->getProjetsFinis(),
                'projet_en_cours' => $seq->getProjetEnCours(),
                'actif_materiel' => number_format($equipe->getActifMateriel(), 2, ',', ' '),
                'actif_creance' => number_format($equipe->getActifCreance(), 2, ',', ' '),
                'actif_dispo' => number_format($equipe->getActifDispo(), 2, ',', ' '),
                'actif_total' => number_format($equipe->getActifTotal(), 2, ',', ' '),
                'passif_capital' => number_format($equipe->getPassifCapital(), 2, ',', ' '),
                'passif_resultat' => number_format($equipe->getActifDispo() - $equipe->getPassifDecouvert(),
                    2, ',', ' '),
                'passif_dette_financiere' => number_format($equipe->getPassifDetteFinanciere(), 2, ',', ' '),
                'passif_dette_fournisseurs' => number_format($equipe->getPassifDetteFournisseurs(), 2, ',', ' '),
                'passif_decouvert' => number_format($equipe->getPassifDecouvert(), 2, ',', ' '),
                'passif_total' => number_format($equipe->getPassifTotal(), 2, ',', ' '),
                'charges_courantes' => number_format($equipe->getChargesCourantes(), 2, ',', ' '),
                'charges_location' => number_format($equipe->getChargesLocation(), 2, ',', ' '),
                'charges_personnel' => number_format($equipe->getChargesPersonnel(), 2, ',', ' '),
                'charges_freelances' => number_format($equipe->getChargesFreelances(), 2, ',', ' '),
                'charges_impot' => number_format($equipe->getChargesImpot(), 2, ',', ' '),
                'charges_amortissements' => number_format($equipe->getChargesAmortissements(), 2, ',', ' '),
                'charges_interet' => number_format($equipe->getChargesInteret(), 2, ',', ' '),
                'tresorerie_solde_initial' => number_format($equipe->getTresorerieSoldeInitial(), 2, ',', ' '),
                'tresorerie_encaissement' => number_format($equipe->getTresorerieEncaissement(), 2, ',', ' '),
                'tresorerie_decaissement' => number_format($equipe->getTresorerieDecaissement(), 2, ',', ' '),
                'tresorerie_solde_final' => number_format($equipe->getTresorerieSoldeFinal(), 2, ',', ' '),
            ];

            return $this->json($array);
        }

        return $this->json([]);

    }


    #[Route(path: '/projets', name: 'api_projets', options: ['expose' => true])]
    public function apiProjets(PropositionRepository $propositionRepository): JsonResponse
    {
        //projets de l'équipe
        //tableau de tableaux
        $propositions = $propositionRepository->findBy(['equipe' => $this->session->getSession()->get('equipe')]);

        $array = [];
        foreach ($propositions as $p) {
            $ar = [
                'nom' => $p->getOffre()?->getTitre(),
                'id' => $p->getId(),
                'facture' => $p->getPrix(),
                'debut' => $p->getPeriode(),
                'a_rendre' => $p->getPeriode() + $p->getOffre()?->getDeadline(),
                'cdp_total' => 12,
                'int_total' => 23,
                'dev_total' => 32,
                'cdp_fait' => 5,
                'int_fait' => 8,
                'dev_fait' => 12,
                'fini' => 0,  //0 encours, 1 fini
                'decline' => $p->getDecline(),
            ];

            $array[] = $ar;
        }

        return $this->json($array);
    }


    #[Route(path: '/listeprojets', name: 'api_listeprojets', options: ['expose' => true])]
    public function apiListeProjets(
        GameRepository           $gameRepository,
        RoleRepository           $roleRepository,
        PropositionRepository    $propositionRepository,
        NecessiterRoleRepository $necessiterRoleRepository,
        UtiliserRoleRepository   $utiliserRoleRepository,
        RecurrenteRepository     $recurrenteRepository,
        RecurrenteRoleRepository $recurrenteRoleRepository
    ): Response
    {
        $game = $gameRepository->find($this->session->getSession()->get('game'));
        if ($game !== null && $game->getPause() === false) {
            $propositions = $propositionRepository->findBy([
                'equipe' => $this->session->getSession()->get('equipe'),
                'etatproposition' => 'V'
            ]);
            $roles = $roleRepository->findBy(['game' => $this->session->getSession()->get('game')]);
            $necessiter = $necessiterRoleRepository->findGame($this->session->getSession()->get('game'));
            $utiliser = $utiliserRoleRepository->findGameEquipe($this->session->getSession()->get('game'),
                $this->session->getSession()->get('equipe'));
            $recurrentes = $recurrenteRepository->findBy(['game' => $this->session->getSession()->get('game')]);
            $trecurrentes = $recurrenteRoleRepository->findGame($this->session->getSession()->get('game'));

            $tRecu = [];

            /** @var RecurrenteRole $n */
            foreach ($trecurrentes as $n) {
                $tRecu[$n->getRecurrente()->getId()][$n->getRole()->getId()] = $n->getNbjour();
            }


            $tNecessite = [];

            /** @var NecessiterRole $n */
            foreach ($necessiter as $n) {
                $tNecessite[$n->getOffre()->getId()][$n->getRole()->getId()] = $n->getNb();
            }

            $tUtilise = [];

            /** @var UtiliserRole $n */
            foreach ($utiliser as $n) {
                $tUtilise[$n->getProposition()->getId()][$n->getRole()->getId()] = $n;
            }

            return $this->render('api/listeProjets.html.twig', [
                'propositions' => $propositions,
                'roles' => $roles,
                'necessiter' => $tNecessite,
                'utiliser' => $tUtilise,
                'recurrentes' => $recurrentes,
                'trecurrente' => $tRecu,
                'gameActif' => $game,
            ]);
        }

        return $this->render('api/listeProjets.html.twig', []);

    }


    #[Route(path: '/gestionglobale', name: 'api_gestionglobale', options: ['expose' => true])]
    public function apiGestionGlobale(
        GameRepository        $gameRepository,
        EquipeRepository      $equipeRepository,
        RoleRepository        $roleRepository,
        SurfaceRepository     $surfaceRepository,
        PropositionRepository $propositionRepository,
        EquipeRoleRepository  $equipeRoleRepository
    ): \Symfony\Component\HttpFoundation\Response
    {
        $game = $gameRepository->find($this->session->getSession()->get('game'));
        if ($game !== null && $game->getPause() === false) {
            $propositions = $propositionRepository->findBy(['equipe' => $this->session->getSession()->get('equipe')]);
            $roles = $roleRepository->findBy(['game' => $this->session->getSession()->get('game')]);
            $rolesEquipe = $equipeRoleRepository->findBy(['equipe' => $this->session->getSession()->get('equipe')]);

            $equipe = $equipeRepository->find($this->session->getSession()->get('equipe'));

            $tRole = [];
            foreach ($rolesEquipe as $r) {
                $tRole[$r->getRole()?->getId()] = $r;
            }

            return $this->render('api/gestionGlobale.html.twig', [
                'propositions' => $propositions,
                'roles' => $roles,
                'equipe' => $equipe,
                'rolesEquipes' => $tRole,
                'options' => $surfaceRepository->findBy(['game' => $this->session->getSession()->get('game')]),

            ]);
        }

        return $this->render('api/gestionGlobale.html.twig', ['roles' => [], 'options' => [], 'equipe' => null]);
    }

    /**
     *
     * @return Response
     */
    #[Route(path: '/listeoffres', name: 'api_listeoffres', options: ['expose' => true])]
    public function apiListeOffres(
        PropositionRepository  $propositionRepository,
        GameRepository         $gameRepository,
        UtiliserRoleRepository $utiliserRoleRepository,
        RoleRepository         $roleRepository,
        TypeProjetRepository   $typeProjetRepository
    ): ?Response
    {
        $game = $gameRepository->find($this->session->getSession()->get('game'));

        if ($game !== null && $game->getPause() === false) {
            $propositions = $propositionRepository->findBy([
                'equipe' => $this->session->getSession()->get('equipe'),
                'periode' => $game->getPeriode()
            ]);
            $roles = $roleRepository->findBy(['game' => $this->session->getSession()->get('game')]);
            $typeProjet = $typeProjetRepository->findBy(['game' => $this->session->getSession()->get('game')]);
            $utiliser = $utiliserRoleRepository->findGameEquipe($this->session->getSession()->get('game'),
                $this->session->getSession()->get('equipe'));

            $tUtilise = [];

            /** @var UtiliserRole $n */
            foreach ($utiliser as $n) {
                $tUtilise[$n->getProposition()?->getId()][$n->getRole()?->getId()] = $n->getNbestime();
            }

            return $this->render('api/apiListeOffres.html.twig', [
                'offres' => $propositions,
                'roles' => $roles,
                'typeProjets' => $typeProjet,
                'utiliser' => $tUtilise,

            ]);
        }

        return $this->render('api/apiListeOffres.html.twig');

    }

    /**
     *
     * @return Response
     */
    #[Route(path: '/resultatsoffres', name: 'api_resultatoffres', options: ['expose' => true])]
    public function apiResultatOffres(
        GameRepository           $gameRepository,
        PropositionRepository    $propositionRepository,
        NecessiterRoleRepository $necessiterRoleRepository,
        UtiliserRoleRepository   $utiliserRoleRepository,
        RoleRepository           $roleRepository

    ): ?Response
    {
        $game = $gameRepository->find($this->session->getSession()->get('game'));
        if ($game !== null && $game->getPause() === false) {
            $propositions = $propositionRepository->findBy([
                'equipe' => $this->session->getSession()->get('equipe'),
                'periode' => $game->getPeriode(),
                'decline' => 1
            ]);
            $necessiter = $necessiterRoleRepository->findGame($this->session->getSession()->get('game'));
            $utiliser = $utiliserRoleRepository->findGameEquipe($this->session->getSession()->get('game'),
                $this->session->getSession()->get('equipe'));
            $roles = $roleRepository->findBy(['game' => $this->session->getSession()->get('game')]);

            $tNecessite = [];

            /** @var NecessiterRole $n */
            foreach ($necessiter as $n) {
                $tNecessite[$n->getOffre()?->getId()][$n->getRole()?->getId()] = $n->getNb();
            }

            $tUtilise = [];

            /** @var UtiliserRole $n */
            foreach ($utiliser as $n) {
                $tUtilise[$n->getProposition()?->getId()][$n->getRole()?->getId()] = $n;
            }

            return $this->render('api/apiResultatOffres.html.twig', [
                'propositions' => $propositions,
                'roles' => $roles,
                'game' => $game,
                'necessiter' => $tNecessite,
                'utiliser' => $tUtilise,
            ]);
        } else {
            return $this->render('api/apiResultatOffres.html.twig');
        }
    }


    #[Route(path: '/situation', name: 'api_situation', options: ['expose' => true])]
    public function apiSituation(EquipeRepository $equipeRepository): Response
    {
        $equipe = $equipeRepository->find($this->session->getSession()->get('equipe'));

        return $this->render('api/apiSituation.html.twig', [
            'equipe' => $equipe,
        ]);
    }


    #[Route(path: '/projets-en-cours', name: 'api_projetsencours', options: ['expose' => true])]
    public function apiProjetsEnCours(
        GameRepository           $gameRepository,
        RoleRepository           $roleRepository,
        PropositionRepository    $propositionRepository,
        EquipeRoleRepository     $equipeRoleRepository,
        NecessiterRoleRepository $necessiterRoleRepository,
        UtiliserRoleRepository   $utiliserRoleRepository
    ): Response
    {
        $game = $gameRepository->find($this->session->getSession()->get('game'));
        $roles = $roleRepository->findBy(['game' => $this->session->getSession()->get('game')]);

        if ($game->getPhase() == 1 || $game->getPhase() == 2) {
            $propositions = $propositionRepository->getPropositionsPrecedentes($this->session->getSession()->get('game'),
                $game->getPeriode(), $this->session->getSession()->get('equipe'));
        } else {
            $propositions = $propositionRepository->findBy([
                'equipe' => $this->session->getSession()->get('equipe'),
                'etatproposition' => 'V'
            ]);
        }

        $rolesEquipe = $equipeRoleRepository->findBy(['equipe' => $this->session->getSession()->get('equipe')]);

        $tRole = [];
        foreach ($rolesEquipe as $r) {
            $tRole[$r->getRole()->getId()] = $r;
        }

        $necessiter = $necessiterRoleRepository->findGame($this->session->getSession()->get('game'));
        $utiliser = $utiliserRoleRepository->findGameEquipe($this->session->getSession()->get('game'),
            $this->session->getSession()->get('equipe'));

        $tNecessite = [];

        /** @var NecessiterRole $n */
        foreach ($necessiter as $n) {
            $tNecessite[$n->getOffre()->getId()][$n->getRole()->getId()] = $n->getNb();
        }

        $tUtilise = [];

        /** @var UtiliserRole $n */
        foreach ($utiliser as $n) {
            $tUtilise[$n->getProposition()->getId()][$n->getRole()->getId()] = $n;
        }

        return $this->render('api/apiProjetsEnCours.html.twig', [
            'roles' => $roles,
            'propositions' => $propositions,
            'game' => $game,
            'RolesEquipes' => $tRole,
            'NecessiterRoles' => $tNecessite,
            'UtiliserRole' => $tUtilise,
        ]);
    }


    #[Route(path: '/graphiques', name: 'api_graphs', options: ['expose' => true])]
    public function apiGraphiques(EquipeRepository $equipeRepository, GameRepository $gameRepository): Response
    {
        $equipe = $equipeRepository->find($this->session->getSession()->get('equipe')); //r�cup�rer de la connexion
        $gameActif = $gameRepository->find($equipe->getGame()->getId());

        return $this->render('api/apiGraphiques.html.twig', [
            'equipes' => $equipeRepository->findBy(['game' => $gameActif->getId()]),
            'gameActif' => $gameActif,
        ]);
    }


    /**
     * Bilan des pénalités du mois pour le joueur, affiché seulement à l'étape 3, une fois le calcul
     * de fin de mois fait. Rien n'est montré avant : se tromper sans avertissement fait partie du jeu.
     */
    #[Route(path: '/bilan-penalites', name: 'api_bilan_penalites', options: ['expose' => true])]
    public function apiBilanPenalites(
        EquipeRepository $equipeRepository,
        \App\Repository\PenaliteRepository $penaliteRepository,
        \App\Service\ExplicationPenalites $explications
    ): Response {
        $equipe = $equipeRepository->find($this->session->getSession()->get('equipe'));
        $game = $equipe?->getGame();
        if ($game === null || (string) $game->getPhase() !== '3') {
            return new Response('');
        }

        $penalites = [];
        $total = 0.0;
        foreach ($penaliteRepository->pourEquipeEtPeriode($equipe->getId(), (int) $game->getPeriode()) as $p) {
            $penalites[] = ['penalite' => $p, 'texte' => $explications->expliquer($p)];
            $total += $p->getTotal();
        }

        return $this->render('api/apiBilanPenalites.html.twig', [
            'penalites' => $penalites,
            'total' => $total,
            'game' => $game,
        ]);
    }

    #[Route(path: '/vos-medailles', name: 'api_vosmedailles', options: ['expose' => true])]
    public function apiVosMedailles(EquipeRepository $equipeRepository, GameRepository $gameRepository): Response
    {
        $equipe = $equipeRepository->find($this->session->getSession()->get('equipe')); //r�cup�rer de la connexion
        $gameActif = $gameRepository->find($equipe->getGame()->getId());

        return $this->render('api/apiVosMedailles.html.twig', [
            'medailles' => $equipe->getMedailles(),
            'gameActif' => $gameActif,
        ]);
    }
}
