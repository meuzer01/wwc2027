<?php

namespace App\Controller\admin;

use App\Entity\Offre;
use App\Entity\TypeProjet;
use App\Repository\GameRepository;
use EasyCorp\Bundle\EasyAdminBundle\Config\Crud;
use EasyCorp\Bundle\EasyAdminBundle\Controller\AbstractCrudController;
use EasyCorp\Bundle\EasyAdminBundle\Field\TextField;
use Sensio\Bundle\FrameworkExtraBundle\Configuration\IsGranted;

#[IsGranted('ROLE_MAITRE')]
class TypeProjetCrudController extends AbstractCrudController
{
    public static function getEntityFqcn(): string
    {
        return TypeProjet::class;
    }

    public GameRepository $gameRepository;

    public function __construct(GameRepository $gameRepository)
    {
        $this->gameRepository = $gameRepository;
    }

    public function configureCrud(Crud $crud): Crud
    {
        return $crud->showEntityActionsInlined();
    }

    public function createEntity(string $entityFqcn)
    {
        $game = $this->gameRepository->find(1);

        return new TypeProjet($game);
    }


    public function configureFields(string $pageName): iterable
    {
        return [
            TextField::new('libelle'),
        ];
    }

}
