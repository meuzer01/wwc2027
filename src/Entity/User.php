<?php

namespace App\Entity;

use Doctrine\Common\Collections\Collection;
use Doctrine\ORM\Mapping as ORM;
use Symfony\Component\Security\Core\User\PasswordAuthenticatedUserInterface;
use Symfony\Component\Security\Core\User\UserInterface;

#[ORM\Entity(repositoryClass: 'App\Repository\UserRepository')]
class User implements UserInterface, PasswordAuthenticatedUserInterface
{
    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column(type: 'integer')]
    private ?int $id = null;

    #[ORM\Column(type: 'string', length: 180, unique: true)]
    private ?string $username = null;

    #[ORM\Column(type: 'text')]
    private string $roles = "[]";

    #[ORM\Column(type: 'string')]
    private ?string $password = null;

    /**
     * @var
     */
    #[ORM\OneToMany(targetEntity: 'App\Entity\Equipe', mappedBy: 'user')]
    private Collection $equipes;

    #[ORM\Column(type: 'string', length: 255)]
    private ?string $email = null;

    /**
     * Mot de passe du joueur, chiffré (pas en clair) pour pouvoir être relu dans le back-office.
     * Choix pédagogique assumé : simplifie la logistique du jeu. Jamais rempli pour un maître.
     * Voir App\Service\MotsDePasseJoueurs.
     */
    #[ORM\Column(type: 'text', nullable: true)]
    private ?string $motDePasseChiffre = null;

    /** Mot de passe saisi dans le formulaire du back-office (non enregistré tel quel) */
    private ?string $motDePasseSaisi = null;

    public function __toString(): string
    {
        return $this->username;
    }

    public function getEquipes() : Collection
    {
        return $this->equipes;
    }

    public function setEquipes(mixed $equipes): void
    {
        $this->equipes = $equipes;
    }

    public function getId(): ?int
    {
        return $this->id;
    }

    public function getUsername(): string
    {
        return (string) $this->username;
    }

    public function setUsername(string $username): self
    {
        $this->username = $username;

        return $this;
    }

    public function getRoles(): array
    {
        $roles = json_decode($this->roles, false);
        // guarantee every user at least has ROLE_USER
        $roles[] = 'ROLE_USER';

        return array_unique($roles);
    }

    public function setRoles(array $roles): self
    {
        $this->roles = json_encode($roles);

        return $this;
    }

    /**
     * @see UserInterface
     */
    public function getPassword(): string
    {
        return (string) $this->password;
    }

    public function setPassword(string $password): self
    {
        $this->password = $password;

        return $this;
    }

    public function getSalt(): void
    {
        // not needed when using the "bcrypt" algorithm in security.yaml
    }

    /**
     * @see UserInterface
     */
    public function eraseCredentials(): void
    {
        // If you store any temporary, sensitive data on the user, clear it here
        // $this->plainPassword = null;
    }

    public function getEmail(): ?string
    {
        return $this->email;
    }

    public function setEmail(string $email): self
    {
        $this->email = $email;

        return $this;
    }

    public function getUserIdentifier(): string
    {
        return $this->username;
    }

    public function getMotDePasseChiffre(): ?string
    {
        return $this->motDePasseChiffre;
    }

    public function setMotDePasseChiffre(?string $motDePasseChiffre): self
    {
        $this->motDePasseChiffre = $motDePasseChiffre;

        return $this;
    }

    public function getMotDePasseSaisi(): ?string
    {
        return $this->motDePasseSaisi;
    }

    public function setMotDePasseSaisi(?string $motDePasseSaisi): self
    {
        $this->motDePasseSaisi = $motDePasseSaisi;

        return $this;
    }

    public function estMaitre(): bool
    {
        return in_array('ROLE_MAITRE', $this->getRoles(), true);
    }
}
