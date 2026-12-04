<?php

namespace App\Controller\admin;

use App\Entity\EquipeRole;
use App\Entity\Game;
use App\Form\EquipeRoleType;
use App\Repository\EquipeRoleRepository;
use App\Repository\GameRepository;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpFoundation\Session\SessionInterface;
use Symfony\Component\Routing\Annotation\Route;
use Sensio\Bundle\FrameworkExtraBundle\Configuration\IsGranted;

#[Route(path: '/maitre/admin/equipe/role')]
#[IsGranted('ROLE_MAITRE')]
class EquipeRoleController extends AbstractController
{
    public function __construct()
    {
    }


    #[Route(path: '/', name: 'equipe_role_index', methods: ['GET'])]
    public function index(EquipeRoleRepository $equipeRoleRepository): Response
    {
        return $this->render('equipe_role/index.html.twig', [
            'equipe_roles' => $equipeRoleRepository->findAll(),
        ]);
    }


    #[Route(path: '/new', name: 'equipe_role_new', methods: ['GET', 'POST'])]
    public function new(
        EntityManagerInterface $entityManager,
        Request $request): Response
    {
        $equipeRole = new EquipeRole();
        $form = $this->createForm(EquipeRoleType::class, $equipeRole);
        $form->handleRequest($request);

        if ($form->isSubmitted() && $form->isValid()) {
            $entityManager->persist($equipeRole);
            $entityManager->flush();

            return $this->redirectToRoute('equipe_role_index');
        }

        return $this->render('equipe_role/new.html.twig', [
            'equipe_role' => $equipeRole,
            'form' => $form->createView(),
        ]);
    }

    #[Route(path: '/{id}', name: 'equipe_role_show', methods: ['GET'])]
    public function show(EquipeRole $equipeRole): Response
    {
        return $this->render('equipe_role/show.html.twig', [
            'equipe_role' => $equipeRole,
        ]);
    }

    #[Route(path: '/{id}/edit', name: 'equipe_role_edit', methods: ['GET', 'POST'])]
    public function edit(
        EntityManagerInterface $entityManager,
        Request $request, EquipeRole $equipeRole): Response
    {
        $form = $this->createForm(EquipeRoleType::class, $equipeRole);
        $form->handleRequest($request);

        if ($form->isSubmitted() && $form->isValid()) {
            $entityManager->flush();

            return $this->redirectToRoute('equipe_role_index');
        }

        return $this->render('equipe_role/edit.html.twig', [
            'equipe_role' => $equipeRole,
            'form' => $form->createView(),
        ]);
    }

    #[Route(path: '/{id}', name: 'equipe_role_delete', methods: ['DELETE'])]
    public function delete(
        EntityManagerInterface $entityManager,
        Request $request, EquipeRole $equipeRole): Response
    {
        if ($this->isCsrfTokenValid('delete'.$equipeRole->getId(), $request->request->get('_token'))) {
            $entityManager->remove($equipeRole);
            $entityManager->flush();
        }

        return $this->redirectToRoute('equipe_role_index');
    }
}
