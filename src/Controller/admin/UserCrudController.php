<?php

namespace App\Controller\admin;

use App\Entity\User;
use Doctrine\ORM\EntityManagerInterface;
use EasyCorp\Bundle\EasyAdminBundle\Config\Action;
use EasyCorp\Bundle\EasyAdminBundle\Config\Actions;
use EasyCorp\Bundle\EasyAdminBundle\Config\Crud;
use EasyCorp\Bundle\EasyAdminBundle\Controller\AbstractCrudController;
use EasyCorp\Bundle\EasyAdminBundle\Dto\BatchActionDto;
use EasyCorp\Bundle\EasyAdminBundle\Field\ChoiceField;
use EasyCorp\Bundle\EasyAdminBundle\Field\EmailField;
use EasyCorp\Bundle\EasyAdminBundle\Field\TextField;
use Symfony\Component\HttpFoundation\RedirectResponse;
use Symfony\Component\Mailer\MailerInterface;
use Symfony\Bridge\Twig\Mime\TemplatedEmail;
use Symfony\Component\Mime\Address;
use Symfony\Component\Mime\Email;
use Symfony\Component\PasswordHasher\Hasher\UserPasswordHasherInterface;
use Sensio\Bundle\FrameworkExtraBundle\Configuration\IsGranted;

#[IsGranted('ROLE_MAITRE')]
class UserCrudController extends AbstractCrudController
{
    public static function getEntityFqcn(): string
    {
        return User::class;
    }

    public function configureCrud(Crud $crud): Crud
    {
        return $crud->showEntityActionsInlined();
    }

    public function configureFields(string $pageName): iterable
    {
        return [

            TextField::new('username'),
            EmailField::new('email'),
            ChoiceField::new('roles')->setChoices(['choices' => ['JOUEUR' => 'ROLE_JOUEUR', 'MAITRE' => 'ROLE_MAITRE']])->renderExpanded()->allowMultipleChoices(),
        ];
    }

    public function configureActions(Actions $actions): Actions
    {
        return $actions
            // ...
            ->addBatchAction(Action::new('init', 'Initialiser Joueurs')
                ->linkToCrudAction('initPassword')
                ->addCssClass('btn btn-primary')
                ->setIcon('fa fa-user-check'))
            ;
    }

    public function initPassword(
        UserPasswordHasherInterface $passwordEncoder, MailerInterface $mailer,
        BatchActionDto $batchActionDto
    ): RedirectResponse
    {
        $className = $batchActionDto->getEntityFqcn();
        $entityManager = $this->container->get('doctrine')->getManagerForClass($className);
        $caracteres = '0123456789abcdefghijklmnopqrstuvwxyzABCDEFGHIJKLMNOPQRSTUVWXYZ';
        $longueurMax = strlen($caracteres);

        foreach ($batchActionDto->getEntityIds() as $id) {
            $user = $entityManager->find($className, $id);
            $chaineAleatoire = '';
            for ($i = 0; $i < 8; $i++)
            {
                $chaineAleatoire .= $caracteres[random_int(0, $longueurMax - 1)];
            }
            $password = $passwordEncoder->hashPassword($user, $chaineAleatoire);
            $user->setPassword($password);
            $entityManager->flush();

            $email = (new TemplatedEmail())
                ->from('wwc@davidannebicque.ovh')
                ->to(new Address($user->getEmail()))
                ->subject('Mot de passe')
                ->htmlTemplate('emails/password.html.twig')
                ->context([
                    'user' => $user,
                    'password' => $chaineAleatoire,
                ]);
            $mailer->send($email);
        }

        return $this->redirect($batchActionDto->getReferrerUrl());

    }

}
