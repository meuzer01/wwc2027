<?php

namespace App\Controller\admin;

use App\Entity\Game;
use App\Entity\TypeProjet;
use App\Form\TypeProjetType;
use App\Repository\GameRepository;
use App\Repository\TypeProjetRepository;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\RequestStack;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpFoundation\Session\SessionInterface;
use Symfony\Component\Routing\Annotation\Route;
use Sensio\Bundle\FrameworkExtraBundle\Configuration\IsGranted;

#[Route(path: '/maitre/admin/type/projet')]
#[IsGranted('ROLE_MAITRE')]
class TypeProjetController extends AbstractController
{
    /** @var Game */
    private $game;

    public function __construct(RequestStack $requestStack, GameRepository $gameRepository)
    {
        $session = $requestStack->getSession();
        $this->game = $gameRepository->find($session->get('game'));
    }


    #[Route(path: '/', name: 'type_projet_index', methods: ['GET'])]
    public function index(TypeProjetRepository $typeProjetRepository): Response
    {
        return $this->render('type_projet/index.html.twig', [
            'type_projets' => $typeProjetRepository->findAll(),
        ]);
    }

    #[Route(path: '/new', name: 'type_projet_new', methods: ['GET', 'POST'])]
    public function new(
        EntityManagerInterface $entityManager,
        Request $request): Response
    {
        $typeProjet = new TypeProjet($this->game);
        $form = $this->createForm(TypeProjetType::class, $typeProjet);
        $form->handleRequest($request);

        if ($form->isSubmitted() && $form->isValid()) {
            $entityManager->persist($typeProjet);
            $entityManager->flush();

            return $this->redirectToRoute('type_projet_index');
        }

        return $this->render('type_projet/new.html.twig', [
            'type_projet' => $typeProjet,
            'form' => $form->createView(),
        ]);
    }

    #[Route(path: '/{id}', name: 'type_projet_show', methods: ['GET'])]
    public function show(TypeProjet $typeProjet): Response
    {
        return $this->render('type_projet/show.html.twig', [
            'type_projet' => $typeProjet,
        ]);
    }

    #[Route(path: '/{id}/edit', name: 'type_projet_edit', methods: ['GET', 'POST'])]
    public function edit(
        EntityManagerInterface $entityManager,
        Request $request, TypeProjet $typeProjet): Response
    {
        $form = $this->createForm(TypeProjetType::class, $typeProjet);
        $form->handleRequest($request);

        if ($form->isSubmitted() && $form->isValid()) {
            $entityManager->flush();

            return $this->redirectToRoute('type_projet_index');
        }

        return $this->render('type_projet/edit.html.twig', [
            'type_projet' => $typeProjet,
            'form' => $form->createView(),
        ]);
    }

    #[Route(path: '/{id}', name: 'type_projet_delete', methods: ['DELETE'])]
    public function delete(
        EntityManagerInterface $entityManager,
        Request $request, TypeProjet $typeProjet): Response
    {
        if ($this->isCsrfTokenValid('delete'.$typeProjet->getId(), $request->request->get('_token'))) {
            $entityManager->remove($typeProjet);
            $entityManager->flush();
        }

        return $this->redirectToRoute('type_projet_index');
    }
}
