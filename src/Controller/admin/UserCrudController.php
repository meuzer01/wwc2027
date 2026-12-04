<?php

namespace App\Controller\admin;

use App\Entity\User;
use App\Service\MotsDePasseJoueurs;
use Doctrine\ORM\EntityManagerInterface;
use EasyCorp\Bundle\EasyAdminBundle\Config\Action;
use EasyCorp\Bundle\EasyAdminBundle\Config\Actions;
use EasyCorp\Bundle\EasyAdminBundle\Config\Crud;
use EasyCorp\Bundle\EasyAdminBundle\Controller\AbstractCrudController;
use EasyCorp\Bundle\EasyAdminBundle\Dto\BatchActionDto;
use EasyCorp\Bundle\EasyAdminBundle\Field\ChoiceField;
use EasyCorp\Bundle\EasyAdminBundle\Field\EmailField;
use EasyCorp\Bundle\EasyAdminBundle\Field\TextField;
use Sensio\Bundle\FrameworkExtraBundle\Configuration\IsGranted;
use Symfony\Bridge\Twig\Mime\TemplatedEmail;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Mailer\Exception\TransportExceptionInterface;
use Symfony\Component\Mailer\MailerInterface;
use Symfony\Component\Mime\Address;

#[IsGranted('ROLE_MAITRE')]
class UserCrudController extends AbstractCrudController
{
    public function __construct(private MotsDePasseJoueurs $motsDePasse)
    {
    }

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

            // Mot de passe lisible des joueurs (liste et fiche)
            TextField::new('motDePasseChiffre', 'Mot de passe')
                ->hideOnForm()
                ->setSortable(false)
                ->formatValue(function ($valeur, User $user) {
                    if ($user->estMaitre()) {
                        return '— (compte maître)';
                    }

                    return $this->motsDePasse->lire($user) ?? 'inconnu : réinitialiser';
                }),

            // Saisie d'un mot de passe choisi par le maître
            TextField::new('motDePasseSaisi', 'Mot de passe')
                ->onlyOnForms()
                ->setRequired(false)
                ->setHelp('Laisser vide pour ne pas le changer. À la création, un mot de passe est généré si ce champ est vide.'),
        ];
    }

    public function configureActions(Actions $actions): Actions
    {
        return $actions
            ->add(Crud::PAGE_INDEX, Action::DETAIL)
            ->addBatchAction(Action::new('init', 'Initialiser + envoyer par mail')
                ->linkToCrudAction('initPassword')
                ->addCssClass('btn btn-primary')
                ->setIcon('fa fa-envelope'))
            ->addBatchAction(Action::new('initSansMail', 'Initialiser sans mail')
                ->linkToCrudAction('initPasswordSansMail')
                ->addCssClass('btn btn-secondary')
                ->setIcon('fa fa-key'))
            ;
    }

    public function persistEntity(EntityManagerInterface $entityManager, $entityInstance): void
    {
        if ($entityInstance instanceof User) {
            // La colonne mot de passe est obligatoire : sans saisie, on en génère un
            $this->motsDePasse->definir($entityInstance, $entityInstance->getMotDePasseSaisi() ?: $this->motsDePasse->generer());
        }
        parent::persistEntity($entityManager, $entityInstance);
    }

    public function updateEntity(EntityManagerInterface $entityManager, $entityInstance): void
    {
        if ($entityInstance instanceof User && $entityInstance->getMotDePasseSaisi()) {
            $this->motsDePasse->definir($entityInstance, $entityInstance->getMotDePasseSaisi());
        }
        parent::updateEntity($entityManager, $entityInstance);
    }

    /**
     * Génère un nouveau mot de passe pour chaque joueur sélectionné, l'envoie par mail
     * et l'affiche au maître.
     */
    public function initPassword(MailerInterface $mailer, BatchActionDto $batchActionDto): Response
    {
        return $this->reinitialiser('init', $batchActionDto, $mailer);
    }

    /**
     * Génère un nouveau mot de passe pour chaque joueur sélectionné et l'affiche au maître,
     * sans envoyer de mail.
     */
    public function initPasswordSansMail(BatchActionDto $batchActionDto): Response
    {
        return $this->reinitialiser('initSansMail', $batchActionDto, null);
    }

    private function reinitialiser(string $nomAction, BatchActionDto $batchActionDto, ?MailerInterface $mailer): Response
    {
        if (!$this->isCsrfTokenValid('ea-batch-action-'.$nomAction, $batchActionDto->getCsrfToken())) {
            throw $this->createAccessDeniedException('Jeton CSRF invalide.');
        }

        $className = $batchActionDto->getEntityFqcn();
        $entityManager = $this->container->get('doctrine')->getManagerForClass($className);
        $resultats = [];

        foreach ($batchActionDto->getEntityIds() as $id) {
            /** @var User|null $user */
            $user = $entityManager->find($className, $id);
            if ($user === null) {
                continue;
            }

            // On ne touche jamais aux comptes maître depuis cette action
            if ($user->estMaitre()) {
                $resultats[] = ['user' => $user, 'password' => null, 'mail' => null, 'erreur' => 'Compte maître : ignoré'];
                continue;
            }

            $motDePasse = $this->motsDePasse->generer();
            $this->motsDePasse->definir($user, $motDePasse);
            $entityManager->flush();

            $mail = null;
            $erreur = null;
            if ($mailer !== null) {
                if (!$user->getEmail()) {
                    $mail = false;
                    $erreur = 'Pas d\'adresse email';
                } else {
                    try {
                        $mailer->send((new TemplatedEmail())
                            ->from('wwc@davidannebicque.ovh')
                            ->to(new Address($user->getEmail()))
                            ->subject('Mot de passe')
                            ->htmlTemplate('emails/password.html.twig')
                            ->context([
                                'user' => $user,
                                'password' => $motDePasse,
                            ]));
                        $mail = true;
                    } catch (TransportExceptionInterface) {
                        $mail = false;
                        $erreur = 'Échec de l\'envoi du mail';
                    }
                }
            }

            $resultats[] = ['user' => $user, 'password' => $motDePasse, 'mail' => $mail, 'erreur' => $erreur];
        }

        $response = $this->render('admin/mots_de_passe.html.twig', [
            'resultats' => $resultats,
            'avecMail' => $mailer !== null,
            'retour' => $batchActionDto->getReferrerUrl(),
        ]);
        // Page contenant des mots de passe en clair : jamais mise en cache
        $response->headers->set('Cache-Control', 'no-store, private');

        return $response;
    }
}
