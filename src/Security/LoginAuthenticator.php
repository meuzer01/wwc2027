<?php

namespace App\Security;

use App\Entity\User;
use App\Repository\EquipeRepository;
use App\Service\MotsDePasseJoueurs;
use App\Repository\UserRepository;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Component\HttpFoundation\RedirectResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\RequestStack;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpFoundation\Session\SessionInterface;
use Symfony\Component\PasswordHasher\Hasher\UserPasswordHasherInterface;
use Symfony\Component\Routing\Generator\UrlGeneratorInterface;
use Symfony\Component\Routing\RouterInterface;
use Symfony\Component\Security\Core\Authentication\Token\TokenInterface;
use Symfony\Component\Security\Core\Exception\AuthenticationException;
use Symfony\Component\Security\Core\Security;
use Symfony\Component\Security\Csrf\CsrfTokenManagerInterface;
use Symfony\Component\Security\Http\Authenticator\AbstractAuthenticator;
use Symfony\Component\Security\Http\Authenticator\Passport\Badge\CsrfTokenBadge;
use Symfony\Component\Security\Http\Authenticator\Passport\Badge\UserBadge;
use Symfony\Component\Security\Http\Authenticator\Passport\Credentials\PasswordCredentials;
use Symfony\Component\Security\Http\Authenticator\Passport\Passport;
use Symfony\Component\Security\Http\EntryPoint\AuthenticationEntryPointInterface;
use Symfony\Component\Security\Http\Util\TargetPathTrait;

class LoginAuthenticator extends AbstractAuthenticator implements AuthenticationEntryPointInterface
{

    use TargetPathTrait;

    private SessionInterface $session;

    public function __construct(
        protected UserRepository            $userRepository,
        protected EquipeRepository          $equipeRepository,
        private EntityManagerInterface      $entityManager,
        private UrlGeneratorInterface       $urlGenerator,
        private CsrfTokenManagerInterface   $csrfTokenManager,
        private UserPasswordHasherInterface $passwordEncoder,
        private RequestStack            $requestStack,
        private RouterInterface             $router,
        private MotsDePasseJoueurs          $motsDePasseJoueurs)
    {
        $this->session = $this->requestStack->getSession();
    }

    public function supports(Request $request): ?bool
    {
        return 'app_login' === $request->attributes->get('_route')
            && $request->isMethod('POST');
    }

    public function start(Request $request, AuthenticationException $authException = null): Response
    {
        return new RedirectResponse(
            $this->router->generate('app_login')
        );
    }

    public function authenticate(Request $request): Passport
    {
        $username = $request->request->get('username');
        $password = $request->request->get('password');

        return new Passport(
            new UserBadge($username),
            new PasswordCredentials($password),
            [
                new CsrfTokenBadge(
                    'authenticate',
                    $request->request->get('_csrf_token')
                ),
//                new RememberMeBadge(),
            ]
        );
    }

    public function onAuthenticationSuccess(Request $request, TokenInterface $token, string $firewallName): ?Response
    {
        if (in_array('ROLE_JOUEUR', $token->getRoleNames(), true)) {
            // Connexion réussie : le mot de passe saisi est le bon, on le mémorise (chiffré)
            // pour le back-office s'il n'était pas encore connu (comptes antérieurs à cette fonction)
            $user = $token->getUser();
            if ($user instanceof User
                && $this->motsDePasseJoueurs->memoriserALaConnexion($user, (string) $request->request->get('password'))) {
                $this->entityManager->flush();
            }

            $equipe = $this->equipeRepository->findOneBy(['user' => $token->getUser()->getId()]);
            if ($equipe === null) {
                // Joueur sans équipe : page d'information plutôt qu'une erreur
                return new RedirectResponse($this->urlGenerator->generate('joueur_sans_equipe'));
            }
            $this->session->set('equipe', $equipe->getId());
            $this->session->set('game', $equipe->getGame()->getId());
            return new RedirectResponse($this->urlGenerator->generate('joueur'));
        } elseif (in_array('ROLE_MAITRE', $token->getRoleNames(), true)) {
            return new RedirectResponse($this->urlGenerator->generate('maitre'));
        }
    }

    public function onAuthenticationFailure(Request $request, AuthenticationException $exception): ?Response
    {
        // Conserve l'erreur et l'identifiant saisi pour les réafficher sur la page de connexion
        $request->getSession()->set(Security::AUTHENTICATION_ERROR, $exception);
        $request->getSession()->set(Security::LAST_USERNAME, (string) $request->request->get('username'));

        return new RedirectResponse(
            $this->router->generate('app_login')
        );
    }
}
