<?php

namespace App\Twig;

use Symfony\Component\HttpFoundation\RequestStack;
use Symfony\Component\Security\Core\Security;
use Twig\Extension\AbstractExtension;
use Twig\TwigFunction;

/**
 * Fournit aux pages la configuration de connexion au serveur temps réel (server.js) :
 * l'adresse du serveur et un jeton signé qui atteste du rôle, de la partie et de l'équipe
 * de l'utilisateur connecté. Le serveur Node vérifie la signature avec le même secret.
 */
class SocketExtension extends AbstractExtension
{
    private const DUREE_JETON = 12 * 3600; // secondes

    public function __construct(
        private Security $security,
        private RequestStack $requestStack,
        private string $socketUrl,
        private string $socketSecret
    ) {
    }

    public function getFunctions(): array
    {
        return [
            new TwigFunction('socket_config', [$this, 'socketConfig']),
        ];
    }

    /**
     * @return array{url: string, token: string}|null null si le temps réel n'est pas configuré
     *                                                 ou si l'utilisateur n'a pas de partie
     */
    public function socketConfig(): ?array
    {
        if ($this->socketSecret === '' || $this->socketUrl === '') {
            return null;
        }

        $session = $this->requestStack->getSession();
        $game = $session->get('game');

        if ($this->security->isGranted('ROLE_MAITRE')) {
            $donnees = ['role' => 'maitre', 'game' => $game ?? 1, 'equipe' => null];
        } elseif ($this->security->isGranted('ROLE_JOUEUR') && $session->get('equipe') !== null && $game !== null) {
            $donnees = ['role' => 'joueur', 'game' => $game, 'equipe' => $session->get('equipe')];
        } else {
            return null;
        }
        $donnees['exp'] = time() + self::DUREE_JETON;

        $charge = self::base64url(json_encode($donnees));
        $signature = self::base64url(hash_hmac('sha256', $charge, $this->socketSecret, true));

        return ['url' => $this->socketUrl, 'token' => $charge.'.'.$signature];
    }

    private static function base64url(string $valeur): string
    {
        return rtrim(strtr(base64_encode($valeur), '+/', '-_'), '=');
    }
}
