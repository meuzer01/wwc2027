<?php

namespace App\Controller\admin;

use App\Entity\Equipe;
use App\Entity\Offre;
use App\Repository\GameRepository;
use EasyCorp\Bundle\EasyAdminBundle\Config\Crud;
use EasyCorp\Bundle\EasyAdminBundle\Controller\AbstractCrudController;
use EasyCorp\Bundle\EasyAdminBundle\Field\AssociationField;
use EasyCorp\Bundle\EasyAdminBundle\Field\ColorField;
use EasyCorp\Bundle\EasyAdminBundle\Field\TextField;
use Sensio\Bundle\FrameworkExtraBundle\Configuration\IsGranted;

#[IsGranted('ROLE_MAITRE')]
class EquipeCrudController extends AbstractCrudController
{
    public $gameRepository;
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

        return new Equipe($game);
    }

    public static function getEntityFqcn(): string
    {
        return Equipe::class;
    }

    public function configureFields(string $pageName): iterable
    {
        return [
            TextField::new('nom'),
            AssociationField::new('user')->autocomplete()->setCrudController(UserCrudController::class),
            ColorField::new('couleur')
        ];
    }
}
