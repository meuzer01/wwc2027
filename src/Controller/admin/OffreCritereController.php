<?php

namespace App\Controller\admin;

use App\Entity\Game;
use App\Entity\OffreCritere;
use App\Form\OffreCritereType;
use App\Repository\GameRepository;
use App\Repository\OffreCritereRepository;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpFoundation\Session\SessionInterface;
use Symfony\Component\Routing\Annotation\Route;
use Sensio\Bundle\FrameworkExtraBundle\Configuration\IsGranted;

#[Route(path: '/maitre/admin/offre/critere')]
#[IsGranted('ROLE_MAITRE')]
class OffreCritereController extends AbstractController
{
    public function __construct()
    {
    }


    #[Route(path: '/', name: 'offre_critere_index', methods: ['GET'])]
    public function index(OffreCritereRepository $offreCritereRepository): Response
    {
        return $this->render('offre_critere/index.html.twig', [
            'offre_criteres' => $offreCritereRepository->findAll(),
        ]);
    }

    #[Route(path: '/new', name: 'offre_critere_new', methods: ['GET', 'POST'])]
    public function new(
        EntityManagerInterface $entityManager,
        Request $request): Response
    {
        $offreCritere = new OffreCritere();
        $form = $this->createForm(OffreCritereType::class, $offreCritere);
        $form->handleRequest($request);

        if ($form->isSubmitted() && $form->isValid()) {
            $entityManager->persist($offreCritere);
            $entityManager->flush();

            return $this->redirectToRoute('offre_critere_index');
        }

        return $this->render('offre_critere/new.html.twig', [
            'offre_critere' => $offreCritere,
            'form' => $form->createView(),
        ]);
    }

    #[Route(path: '/{id}', name: 'offre_critere_show', methods: ['GET'])]
    public function show(OffreCritere $offreCritere): Response
    {
        return $this->render('offre_critere/show.html.twig', [
            'offre_critere' => $offreCritere,
        ]);
    }

    #[Route(path: '/{id}/edit', name: 'offre_critere_edit', methods: ['GET', 'POST'])]
    public function edit(
        EntityManagerInterface $entityManager,
        Request $request, OffreCritere $offreCritere): Response
    {
        $form = $this->createForm(OffreCritereType::class, $offreCritere);
        $form->handleRequest($request);

        if ($form->isSubmitted() && $form->isValid()) {
            $entityManager->flush();

            return $this->redirectToRoute('offre_critere_index');
        }

        return $this->render('offre_critere/edit.html.twig', [
            'offre_critere' => $offreCritere,
            'form' => $form->createView(),
        ]);
    }

    #[Route(path: '/{id}', name: 'offre_critere_delete', methods: ['DELETE'])]
    public function delete(
        EntityManagerInterface $entityManager,
        Request $request, OffreCritere $offreCritere): Response
    {
        if ($this->isCsrfTokenValid('delete'.$offreCritere->getId(), $request->request->get('_token'))) {
            $entityManager->remove($offreCritere);
            $entityManager->flush();
        }

        return $this->redirectToRoute('offre_critere_index');
    }
}
