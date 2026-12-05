<?php

namespace App\Controller;

use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\RedirectResponse;
use Symfony\Component\Routing\Annotation\Route;

class DefaultController extends AbstractController
{
    /**
     * Accueil : l'écran de démarrage du jeu est la page de connexion ; une personne déjà connectée
     * reprend directement sa partie (maître ou joueur).
     */
    #[Route(path: '/', name: 'homepage')]
    public function index(): RedirectResponse
    {
        if ($this->isGranted('ROLE_MAITRE')) {
            return $this->redirectToRoute('maitre');
        }
        if ($this->isGranted('ROLE_JOUEUR')) {
            return $this->redirectToRoute('joueur');
        }

        return $this->redirectToRoute('app_login');
    }
}
