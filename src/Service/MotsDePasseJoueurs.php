<?php

namespace App\Service;

use App\Entity\User;
use Symfony\Component\PasswordHasher\Hasher\UserPasswordHasherInterface;

/**
 * Mots de passe des joueurs consultables dans le back-office.
 *
 * Choix pédagogique assumé : le maître doit pouvoir retrouver le mot de passe d'un joueur.
 * Pour limiter le risque, le mot de passe n'est pas stocké en clair mais chiffré
 * (libsodium, clé dérivée du secret de l'application APP_SECRET) : une copie de la base
 * seule ne permet pas de le lire. La connexion, elle, utilise toujours le hash habituel.
 *
 * Les comptes maître ne sont jamais concernés.
 * Si APP_SECRET change, les mots de passe déjà enregistrés deviennent illisibles :
 * il suffit alors de réinitialiser les joueurs.
 */
class MotsDePasseJoueurs
{
    /** Caractères des mots de passe générés : sans 0/O, 1/l/I, faciles à recopier */
    private const CARACTERES = '23456789abcdefghjkmnpqrstuvwxyzABCDEFGHJKLMNPQRSTUVWXYZ';
    private const LONGUEUR = 10;

    private string $cle;

    public function __construct(
        private UserPasswordHasherInterface $passwordHasher,
        string $secret
    ) {
        $this->cle = sodium_crypto_generichash('wwc-mots-de-passe-joueurs|'.$secret, '', SODIUM_CRYPTO_SECRETBOX_KEYBYTES);
    }

    /**
     * Définit le mot de passe de connexion et, pour un joueur, en garde une copie chiffrée lisible.
     */
    public function definir(User $user, string $motDePasse): void
    {
        $user->setPassword($this->passwordHasher->hashPassword($user, $motDePasse));
        $user->setMotDePasseChiffre($user->estMaitre() ? null : $this->chiffrer($motDePasse));
    }

    /**
     * Mot de passe en clair du joueur, ou null s'il n'est pas connu
     * (compte maître, joueur jamais réinitialisé ni connecté depuis la mise en place).
     */
    public function lire(User $user): ?string
    {
        if ($user->estMaitre() || $user->getMotDePasseChiffre() === null) {
            return null;
        }

        return $this->dechiffrer($user->getMotDePasseChiffre());
    }

    /**
     * Après une connexion réussie d'un joueur : mémorise son mot de passe s'il n'était pas
     * encore connu (comptes créés avant cette fonctionnalité) ou s'il a changé.
     *
     * @return bool true si une mise à jour a été faite
     */
    public function memoriserALaConnexion(User $user, string $motDePasse): bool
    {
        if ($user->estMaitre() || $motDePasse === '' || $this->lire($user) === $motDePasse) {
            return false;
        }
        $user->setMotDePasseChiffre($this->chiffrer($motDePasse));

        return true;
    }

    public function generer(): string
    {
        $motDePasse = '';
        $max = strlen(self::CARACTERES) - 1;
        for ($i = 0; $i < self::LONGUEUR; $i++) {
            $motDePasse .= self::CARACTERES[random_int(0, $max)];
        }

        return $motDePasse;
    }

    private function chiffrer(string $clair): string
    {
        $nonce = random_bytes(SODIUM_CRYPTO_SECRETBOX_NONCEBYTES);

        return base64_encode($nonce.sodium_crypto_secretbox($clair, $nonce, $this->cle));
    }

    private function dechiffrer(string $chiffre): ?string
    {
        $brut = base64_decode($chiffre, true);
        if ($brut === false || strlen($brut) <= SODIUM_CRYPTO_SECRETBOX_NONCEBYTES) {
            return null;
        }
        $clair = sodium_crypto_secretbox_open(
            substr($brut, SODIUM_CRYPTO_SECRETBOX_NONCEBYTES),
            substr($brut, 0, SODIUM_CRYPTO_SECRETBOX_NONCEBYTES),
            $this->cle
        );

        return $clair === false ? null : $clair;
    }
}
