<?php

namespace App\Controller;

use App\Repository\EquipeRepository;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Annotation\Route;
use Sensio\Bundle\FrameworkExtraBundle\Configuration\IsGranted;

#[IsGranted('ROLE_JOUEUR')]
class JoueurController extends AbstractController
{
    #[Route(path: '/joueur', name: 'joueur')]
    public function index(EquipeRepository $equipeRepository): Response
    {
        $equipe = $equipeRepository->findOneBy(['user' => $this->getUser()->getId()]);
        if ($equipe === null) {
            return $this->redirectToRoute('joueur_sans_equipe');
        }

        return $this->render('joueur/index.html.twig', [
            'joueur' => $this->getUser(),
            'equipe' => $equipe
        ]);
    }

    #[Route(path: '/joueur/sans-equipe', name: 'joueur_sans_equipe')]
    public function sansEquipe(Request $request, EquipeRepository $equipeRepository): Response
    {
        // Si une équipe a été attribuée entre-temps : on l'enregistre en session et on renvoie vers le jeu
        $equipe = $equipeRepository->findOneBy(['user' => $this->getUser()->getId()]);
        if ($equipe !== null) {
            $request->getSession()->set('equipe', $equipe->getId());
            $request->getSession()->set('game', $equipe->getGame()->getId());

            return $this->redirectToRoute('joueur');
        }

        return $this->render('joueur/sans_equipe.html.twig', [
            'joueur' => $this->getUser(),
        ]);
    }

    #[Route(path: '/joueur/config', name: 'joueur_config')]
    public function config(
        EntityManagerInterface $entityManager,
        Request $request, EquipeRepository $equipeRepository): Response
    {
        $equipe = $equipeRepository->findOneBy(['user' => $this->getUser()->getId()]);
        if ($equipe !== null) {
            if ($request->isMethod('POST')) {
                if (!$this->isCsrfTokenValid('config_equipe', $request->request->get('_token'))) {
                    throw $this->createAccessDeniedException('Jeton CSRF invalide.');
                }
                // Nom d'équipe : texte simple, sans balise, 100 caractères maximum
                $nom = trim(strip_tags((string) $request->request->get('nom_equipe')));
                if ($nom !== '') {
                    $equipe->setNom(mb_substr($nom, 0, 100));
                    $entityManager->flush();
                }
            }

            return $this->render('joueur/config.html.twig', [
                'joueur' => $this->getUser(),
                'equipe' => $equipe
            ]);
        }

        return $this->redirectToRoute('joueur_sans_equipe');
    }

    #[Route(path: '/aide-memoire', name: 'aide_memoire')]
    public function aideMemoire(EquipeRepository $equipeRepository): Response
    {
        $equipe = $equipeRepository->findOneBy(['user' => $this->getUser()->getId()]);
        if ($equipe !== null) {
            $game = $equipe->getGame();

            return $this->render('joueur/aide-memoire.html.twig', [
                'equipe'   => $equipe,
                'game'     => $game,
                'surfaces' => $game->getSurfaces(),
            ]);

        }

        return $this->redirectToRoute('joueur_sans_equipe');
    }

    #[Route(path: '/aide-memoire.json', name: 'aide_memoire_json')]
    public function aideMemoireJson(EquipeRepository $equipeRepository): Response
    {
        $equipe = $equipeRepository->findOneBy(['user' => $this->getUser()->getId()]);
        $tData = [];
        if ($equipe !== null) {
            $game = $equipe->getGame();

            foreach ($equipe->getRoles() as $role) {
                $tData['roles'][] = [
                    'id_role' => $role->getRole()->getId(),
                    'role' => $role->getRole()->getLibelle(),
                    'nbCDD' => $role->getNbCDD(),
                    'nbJourMois' => $game->getNbJourMois()
                ];
            }

            $tData['ordinateurs'] = [
                'materiel' => $equipe->getMateriel(),
                'materielLoue' => $equipe->getMaterielLoue()
            ];

            $tData['surface'] = [
                'libelle' => $equipe->getSurface()?->getLibelle()
            ];

            foreach ($game->getSurfaces() as $surface) {
                $tData['surfaces'][] = [
                    'display' => $surface->getDisplay(),
                    'libelle' => $surface->getLibelle(),
                    'tarif' => $surface->getTarif(),
                    'capacite' => $surface->getCapaciteMaximal()
                ];
            }

            $tData['finances'] = [
                'tresorerieSoldeFinal' => $equipe->getTresorerieSoldeFinal(),
                'coeffElectricite' => $game->getCoeffElectricite(),
                'coeffTelephonie' => $game->getCoeffTelephonie(),
                'coeffDeplacement' => $game->getCoeffDeplacement(),
                'coeffAutres' => $game->getCoeffAutres()
            ];


            return $this->json($tData);

        }

        return $this->json($tData);
    }
}
