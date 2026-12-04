<?php

namespace App\Controller\admin;

use App\Entity\Equipe;
use App\Entity\EquipeRole;
use App\Repository\RoleRepository;
use Doctrine\ORM\EntityManagerInterface;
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
    public function __construct(GameRepository $gameRepository, private RoleRepository $roleRepository)
    {
        $this->gameRepository = $gameRepository;
    }

    /**
     * À la création d'une équipe, on lui attribue un « rôle d'équipe » par métier de la partie
     * (1 salarié en CDD par métier, comme lors de l'initialisation), sans quoi le jeu ne peut
     * pas calculer ses effectifs.
     */
    public function persistEntity(EntityManagerInterface $entityManager, $entityInstance): void
    {
        if ($entityInstance instanceof Equipe && $entityInstance->getGame() !== null) {
            foreach ($this->roleRepository->findBy(['game' => $entityInstance->getGame()->getId()]) as $role) {
                $equipeRole = new EquipeRole();
                $equipeRole->setRole($role);
                $equipeRole->setEquipe($entityInstance);
                $entityInstance->addRole($equipeRole);
                $entityManager->persist($equipeRole);
            }
        }

        parent::persistEntity($entityManager, $entityInstance);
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
