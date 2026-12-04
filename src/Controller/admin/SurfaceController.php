<?php

namespace App\Controller\admin;

use App\Entity\Game;
use App\Entity\Surface;
use App\Form\SurfaceType;
use App\Repository\GameRepository;
use App\Repository\SurfaceRepository;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\RequestStack;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpFoundation\Session\SessionInterface;
use Symfony\Component\Routing\Annotation\Route;
use Sensio\Bundle\FrameworkExtraBundle\Configuration\IsGranted;

#[Route(path: '/maitre/admin/surface')]
#[IsGranted('ROLE_MAITRE')]
class SurfaceController extends AbstractController
{
    /** @var Game */
    private $game;

    public function __construct(RequestStack $requestStack, GameRepository $gameRepository)
    {
        $session = $requestStack->getSession();
        $this->game = $gameRepository->find($session->get('game'));
    }


    #[Route(path: '/', name: 'surface_index', methods: ['GET'])]
    public function index(SurfaceRepository $surfaceRepository): Response
    {
        return $this->render('surface/index.html.twig', [
            'surfaces' => $surfaceRepository->findAll(),
        ]);
    }

    #[Route(path: '/new', name: 'surface_new', methods: ['GET', 'POST'])]
    public function new(
        EntityManagerInterface $entityManager,
        Request $request): Response
    {
        $surface = new Surface($this->game);
        $form = $this->createForm(SurfaceType::class, $surface);
        $form->handleRequest($request);

        if ($form->isSubmitted() && $form->isValid()) {
            $entityManager->persist($surface);
            $entityManager->flush();

            return $this->redirectToRoute('surface_index');
        }

        return $this->render('surface/new.html.twig', [
            'surface' => $surface,
            'form' => $form->createView(),
        ]);
    }

    #[Route(path: '/{id}', name: 'surface_show', methods: ['GET'])]
    public function show(Surface $surface): Response
    {
        return $this->render('surface/show.html.twig', [
            'surface' => $surface,
        ]);
    }

    #[Route(path: '/{id}/edit', name: 'surface_edit', methods: ['GET', 'POST'])]
    public function edit(
        EntityManagerInterface $entityManager,
        Request $request, Surface $surface): Response
    {
        $form = $this->createForm(SurfaceType::class, $surface);
        $form->handleRequest($request);

        if ($form->isSubmitted() && $form->isValid()) {
            $entityManager->flush();

            return $this->redirectToRoute('surface_index');
        }

        return $this->render('surface/edit.html.twig', [
            'surface' => $surface,
            'form' => $form->createView(),
        ]);
    }

    #[Route(path: '/{id}', name: 'surface_delete', methods: ['DELETE'])]
    public function delete(
        EntityManagerInterface $entityManager,
        Request $request, Surface $surface): Response
    {
        if ($this->isCsrfTokenValid('delete'.$surface->getId(), $request->request->get('_token'))) {
            $entityManager->remove($surface);
            $entityManager->flush();
        }

        return $this->redirectToRoute('surface_index');
    }
}
