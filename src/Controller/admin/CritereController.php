<?php

namespace App\Controller\admin;

use App\Entity\Critere;
use App\Form\CritereType;
use App\Repository\CritereRepository;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Annotation\Route;
use Sensio\Bundle\FrameworkExtraBundle\Configuration\IsGranted;

#[Route(path: '/maitre/admin/critere')]
#[IsGranted('ROLE_MAITRE')]
class CritereController extends AbstractController
{
    public function __construct()
    {
    }

    #[Route(path: '/', name: 'critere_index', methods: ['GET'])]
    public function index(CritereRepository $critereRepository): Response
    {
        return $this->render('critere/index.html.twig', [
            'criteres' => $critereRepository->findAll(),
        ]);
    }


    #[Route(path: '/new', name: 'critere_new', methods: ['GET', 'POST'])]
    public function new(
        EntityManagerInterface $entityManager,
        Request $request): Response
    {
        $critere = new Critere();
        $form = $this->createForm(CritereType::class, $critere);
        $form->handleRequest($request);

        if ($form->isSubmitted() && $form->isValid()) {
            $entityManager->persist($critere);
            $entityManager->flush();

            return $this->redirectToRoute('critere_index');
        }

        return $this->render('critere/new.html.twig', [
            'critere' => $critere,
            'form' => $form->createView(),
        ]);
    }


    #[Route(path: '/{id}', name: 'critere_show', methods: ['GET'])]
    public function show(Critere $critere): Response
    {
        return $this->render('critere/show.html.twig', [
            'critere' => $critere,
        ]);
    }


    #[Route(path: '/{id}/edit', name: 'critere_edit', methods: ['GET', 'POST'])]
    public function edit(
        EntityManagerInterface $entityManager,
        Request $request, Critere $critere): Response
    {
        $form = $this->createForm(CritereType::class, $critere);
        $form->handleRequest($request);

        if ($form->isSubmitted() && $form->isValid()) {
            $entityManager->flush();

            return $this->redirectToRoute('critere_index');
        }

        return $this->render('critere/edit.html.twig', [
            'critere' => $critere,
            'form' => $form->createView(),
        ]);
    }


    #[Route(path: '/{id}', name: 'critere_delete', methods: ['DELETE'])]
    public function delete(
        EntityManagerInterface $entityManager,
        Request $request, Critere $critere): Response
    {
        if ($this->isCsrfTokenValid('delete'.$critere->getId(), $request->request->get('_token'))) {
            $entityManager->remove($critere);
            $entityManager->flush();
        }

        return $this->redirectToRoute('critere_index');
    }
}
