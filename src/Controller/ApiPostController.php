<?php

namespace App\Controller;

use App\Entity\EquipeRole;
use App\Repository\EquipeRepository;
use App\Repository\EquipeRoleRepository;
use App\Repository\GameRepository;
use App\Repository\PropositionRepository;
use App\Repository\SurfaceRepository;
use App\Repository\TypeProjetRepository;
use App\Repository\UtiliserRoleRepository;
use App\Service\GestionPhases;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\RequestStack;
use Symfony\Component\Routing\Annotation\Route;
use Sensio\Bundle\FrameworkExtraBundle\Configuration\IsGranted;

/**
 * Class APIPostController
 * @package App\Controller
 */
#[Route(path: '/api')]
class ApiPostController extends AbstractController
{
    public function __construct(
        protected RequestStack $session,
        protected EntityManagerInterface $entityManager
    ){}

    #[Route(path: '/setAffectationProposition', name: 'api_set_affectation_proposition', options: ['expose' => true], methods: ['POST'])]
    public function setAffectationProposition(
        Request $request,
        PropositionRepository $propositionRepository,
        GameRepository $gameRepository,
        EquipeRepository $equipeRepository,
        UtiliserRoleRepository $utiliserRoleRepository
    ): JsonResponse {
        $proposition = explode('_', $request->request->get('proposition'));
        $role = $request->request->get('champ');
        $valeur = abs((int) $request->request->get('valeur'));

        if ($this->session->getSession()->has('equipe') === false) {
            return $this->json('session', 500);
        } else {
            $equipe = $this->session->getSession()->get('equipe');


            $verif = $propositionRepository->findOneBy(['id' => $proposition[1], 'equipe' => $equipe]);
            $game = $gameRepository->find($this->session->getSession()->get('game'));
            $eq = $equipeRepository->find($equipe);
            if ($verif !== null && $game->getPhase() === '2b' && $game->getPause() === false) {
                $ur = $utiliserRoleRepository->findOneBy([
                    'proposition' => $proposition[1],
                    'role'        => $role
                ]);
                if ((int)$valeur >= 0) {

                    $eq->setLog(' +++++++ ' . htmlspecialchars((string) $ur->getRole()->getLibelle(), ENT_QUOTES) . '  Prévision de travail sur le projet ' . htmlspecialchars((string) $verif->getOffre()->getTitre(), ENT_QUOTES) . ' : ' . (int) $valeur . '<br />');
                    $ur->setNbjourtravailprevu($valeur); //nbsalarie ? ou nbfait ?
                    $this->entityManager->persist($eq);
                } else {
                    $ur->setNbjourtravailprevu(0);
                }
                $this->entityManager->persist($ur);
                $this->entityManager->flush();

                return $this->json($ur->getJson(), 200);

            }

            return $this->json('Triche', 500);

        }
    }


    #[Route(path: '/setAffectationGenerale', name: 'api_set_affectation_generale', options: ['expose' => true], methods: ['POST'])]
    public function setAffectationGenerale(
        Request $request,
        EquipeRepository $equipeRepository,
        GameRepository $gameRepository,
        SurfaceRepository $surfaceRepository,
        EquipeRoleRepository $equipeRoleRepository
    ): JsonResponse
    {
        $type = $request->request->get('type');
        $valeur = abs((int) $request->request->get('valeur'));
        $role = $request->request->get('role');

        if ($this->session->getSession()->has('equipe') === false) {
            return $this->json('session', 500);
        } else {
            $equipe = $equipeRepository->find($this->session->getSession()->get('equipe'));

            $game = $gameRepository->find($this->session->getSession()->get('game'));

            if ($game->getPhase() === '2b' && $game->getPause() === false) {
                //todo: gérer les données globales

                $json = [];
                switch ($type) {
                    case 'materiel':
                        $equipe->setAchatMateriel($valeur);
                        $json = [
                            'type'      => 'materiel',
                            'valeur'    => $valeur,
                            'equipe'    => $equipe->getId(),
                            'unite'     => 'machine(s)',
                            'totaljour' => 0
                        ];
                        $this->entityManager->persist($equipe);
                        break;
                    case 'surface':
                        $surf = $surfaceRepository->findOneBy(['id' => $valeur, 'game' => $game->getId()]);
                        if ($surf === null) {
                            return $this->json('Triche', 400);
                        }
                        $json = [
                            'type'      => 'surface',
                            'valeur'    => $surf->getDisplay(),
                            'equipe'    => $equipe->getId(),
                            'unite'     => 'm2',
                            'totaljour' => 0
                        ];
                        $equipe->setSurface($surf);
                        $this->entityManager->persist($equipe);
                        break;
                    case 'free':
                        /** @var EquipeRole $r */
                        $r = $equipeRoleRepository->findOneBy([
                            'equipe' => $equipe->getId(),
                            'role'   => $role
                        ]);
                        $totalJour = 0;

                        if ($r) {
                            $r->setNbEmbaucheFreelance($valeur);
                            $totalJour = ($r->getNbCDD() + $r->getNbEmbaucheCDD()) * 20 + $r->getNbEmbaucheFreelance();
                            $this->entityManager->persist($r);
                        }

                        $json = [
                            'type'         => $role . '_free',
                            'typeCapacite' => $role,
                            'valeur'       => $valeur,
                            'equipe'       => $equipe->getId(),
                            'unite'        => 'jour(s)',
                            'totaljour'    => $totalJour
                        ];
                        break;
                    case 'cdd':

                        $r = $equipeRoleRepository->findOneBy([
                            'equipe' => $equipe->getId(),
                            'role'   => $role
                        ]);
                        $totalJour = 0;
                        if ($r) {
                            $r->setNbEmbaucheCDD($valeur);
                            $totalJour = ($r->getNbCDD() + $r->getNbEmbaucheCDD()) * 20 + $r->getNbEmbaucheFreelance();
                            $this->entityManager->persist($r);
                        }
                        $json = [
                            'type'         => $role . '_cdd',
                            'typeCapacite' => $role,
                            'valeur'       => $valeur,
                            'equipe'       => $equipe->getId(),
                            'unite'        => 'employé(s)',
                            'totaljour'    => $totalJour
                        ];
                        break;
                }

                $this->entityManager->flush();

                return $this->json($json, 200);

            } else {
                return $this->json('Triche', 500);
            }
        }
    }


    #[Route(path: '/setRepondOffre', name: 'api_set_repond_offre', options: ['expose' => true], methods: ['POST'])]
    public function setRepondOffre(
        Request $request,
        PropositionRepository $propositionRepository,
        GameRepository $gameRepository,
        TypeProjetRepository $typeProjetRepository,
        UtiliserRoleRepository $utiliserRoleRepository
    ): JsonResponse
    {
        $proposition = explode('_', $request->request->get('proposition'));
        $valeur = $request->request->get('valeur');
        $role = $request->request->get('role');
        if ($this->session->getSession()->has('equipe') === false) {
            return $this->json('session', 500);
        } else {
            $equipe = $this->session->getSession()->get('equipe');

            $verif = $propositionRepository->findOneBy([
                'id'     => trim($proposition[1]),
                'equipe' => $equipe
            ]);
            $game = $gameRepository->find($this->session->getSession()->get('game'));


            if ($verif !== null && $game->getPhase() === '1b' && $game->getPause() === false) //todo: ajouter vérification proposition nouvelle
            {
                if ($role === 'prix') {
                    $verif->setPrix(abs((float) $valeur));
                    $this->entityManager->persist($verif);
                } elseif ($role === 'typeprojet') {
                    $t = $typeProjetRepository->findOneBy([
                        'game' => $this->session->getSession()->get('game'),
                        'id'   => $valeur
                    ]);
                    if ($t) {
                        $verif->setTypeprojet($t);
                        $this->entityManager->persist($verif);
                    }
                } else {
                    $role = explode('-', $role);
                    $ur = $utiliserRoleRepository->findOneBy([
                        'proposition' => $proposition,
                        'role'        => trim($role[1])
                    ]);
                    if ((int)$valeur >= 0) {
                        $ur->setNbestime(abs((int) $valeur)); //nbsalarie ? ou nbfait ?
                    } else {
                        $ur->setNbestime(0);
                    }
                    $this->entityManager->persist($ur);
                }
                $this->entityManager->flush();

                return $this->json($verif->getJson($role), 200);

            }

            return $this->json('Triche', 500);

        }
    }


    #[Route(path: '/setAffectationOffre', name: 'api_set_affectation_offre', options: ['expose' => true], methods: ['POST'])]
    public function setAffectationOffre(
        Request $request,
        PropositionRepository $propositionRepository,
        GameRepository $gameRepository
    ): JsonResponse
    {
        $proposition = explode('_', $request->request->get('proposition'));
        $request->request->get('champ');
        $valeur = $request->request->get('valeur');
        if ($this->session->getSession()->has('equipe') === false) {
            return $this->json('session', 500);
        } else {
            $equipe = $this->session->getSession()->get('equipe');

            $verif = $propositionRepository->findOneBy([
                'id'     => trim($proposition[1]),
                'equipe' => $equipe
            ]);
            $game = $gameRepository->find($this->session->getSession()->get('game'));


            if ($verif !== null && $game->getPhase() === '1b' && $game->getPause() === false) //todo: ajouter vérification proposition nouvelle
            {
                $verif->setDecline($valeur);
                $this->entityManager->persist($verif);
                $this->entityManager->flush();

                return $this->json([
                    'valeur'      => $verif->getDecline(),
                    'equipe'      => $equipe,
                    'proposition' => $verif->getid(),
                    'offre'       => $verif->getOffre()->getid()
                ], 200);

            } else {
                return $this->json('Triche', 500);
            }

        }
    }


    #[Route(path: '/setFinPhase', name: 'api_maitre_update_fin_phase', options: ['expose' => true], methods: ['POST'])]
    #[IsGranted('ROLE_MAITRE')]
    public function setFinPhase(
        Request $request,
        GameRepository $gameRepository,
        GestionPhases $gestionPhases
    ): JsonResponse
    {
        $gameId = $this->session->getSession()->get('game');
        $game = $gameId === null ? null : $gameRepository->find($gameId);
        if ($game === null) {
            return $this->json(['erreur' => 'Partie introuvable en session : rechargez la page du maître.'], 409);
        }

        $etape = (string) $request->request->get('etape');
        if (!in_array($etape, GestionPhases::ETAPES, true)) {
            return $this->json('etape invalide', 400);
        }

        try {
            // Sauvegarde de l'étape quittée, traitements (calcul de fin de mois...), nouvelle étape
            $gestionPhases->avancer($game, $etape, $this->dureeDemandee($request));
        } catch (\DomainException $e) {
            return $this->json(['erreur' => $e->getMessage(), 'etape' => $game->getPhase()], 409);
        }

        return $this->json($this->etatPartie($game), 200);
    }

    /**
     * Retour à l'étape précédente : restaure l'état de la partie à la fin de cette étape.
     */
    #[Route(path: '/retourArriere', name: 'api_maitre_retour_arriere', options: ['expose' => true], methods: ['POST'])]
    #[IsGranted('ROLE_MAITRE')]
    public function retourArriere(
        Request $request,
        GameRepository $gameRepository,
        GestionPhases $gestionPhases
    ): JsonResponse
    {
        $gameId = $this->session->getSession()->get('game');
        $game = $gameId === null ? null : $gameRepository->find($gameId);
        if ($game === null) {
            return $this->json(['erreur' => 'Partie introuvable en session : rechargez la page du maître.'], 409);
        }

        $sauvegarde = $gestionPhases->reculer($game, $this->dureeDemandee($request));
        if ($sauvegarde === null) {
            return $this->json(['erreur' => 'Aucune étape précédente en mémoire.'], 409);
        }

        return $this->json($this->etatPartie($gameRepository->find($gameId)), 200);
    }

    /**
     * Le maître active ou désactive la bannière 3D des joueurs.
     */
    #[Route(path: '/banniere', name: 'api_maitre_banniere', options: ['expose' => true], methods: ['POST'])]
    #[IsGranted('ROLE_MAITRE')]
    public function banniere(Request $request, GameRepository $gameRepository): JsonResponse
    {
        $gameId = $this->session->getSession()->get('game');
        $game = $gameId === null ? null : $gameRepository->find($gameId);
        if ($game === null) {
            return $this->json(['erreur' => 'Partie introuvable en session : rechargez la page du maître.'], 409);
        }

        $game->setBanniere3d($request->request->getBoolean('active'));
        $this->entityManager->flush();

        return $this->json(['active' => $game->isBanniere3d()], 200);
    }

    /** Durée de l'étape en minutes (15 par défaut), bornée entre 1 et 240 */
    private function dureeDemandee(Request $request): int
    {
        return max(1, min(240, (int) $request->request->get('duree', 15)));
    }

    private function etatPartie(\App\Entity\Game $game): array
    {
        return [
            'etape' => $game->getPhase(),
            'periode' => $game->getPeriode(),
            'fin' => $game->getFinPhaseTimestamp(),
            'heure' => $game->getFinPhaseTexte(),
        ];
    }
}
