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
        GameRepository $gameRepository
    ): JsonResponse
    {
        $game = $gameRepository->find($this->session->getSession()->get('game'));
        if ($game !== null) {
            $etape = (string) $request->request->get('etape');
            if (!in_array($etape, ['1a', '1b', '2a', '2b', '3'], true)) {
                return $this->json('etape invalide', 400);
            }

            // Durée de la nouvelle phase en minutes (15 par défaut), bornée entre 1 et 240
            $duree = (int) $request->request->get('duree', 15);
            $duree = max(1, min(240, $duree));
            $game->demarrerPhase($duree);

            $game->setPhase($etape);
            // Nouveau mois seulement en avançant vers 1A, pas en revenant en arrière (bouton Précédent)
            if ($etape === '1a' && !$request->request->getBoolean('retour')) {
                $game->incPeriode();
            }

            $this->entityManager->persist($game);
            $this->entityManager->flush();

            return $this->json([
                'fin' => $game->getFinPhaseTimestamp(),
                'heure' => $game->getFinPhaseTexte(),
                'duree' => $duree,
            ], 200);
        }

        return $this->json(false, 500);

    }
}
