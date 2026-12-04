<?php

namespace App\Controller\admin;

use App\Entity\NecessiterRole;
use EasyCorp\Bundle\EasyAdminBundle\Controller\AbstractCrudController;
use Sensio\Bundle\FrameworkExtraBundle\Configuration\IsGranted;

#[IsGranted('ROLE_MAITRE')]
class NecessiterRoleCrudController extends AbstractCrudController
{
    public static function getEntityFqcn(): string
    {
        return NecessiterRole::class;
    }

    /*
    public function configureFields(string $pageName): iterable
    {
        return [
            IdField::new('id'),
            TextField::new('title'),
            TextEditorField::new('description'),
        ];
    }
    */
}
