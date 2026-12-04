<?php

namespace App\Entity;

use Doctrine\Common\Collections\Collection;
use Doctrine\ORM\Mapping as ORM;

/**
 * Recurrente
 */
#[ORM\Entity(repositoryClass: 'App\Repository\RecurrenteRepository')]
#[ORM\Table]
class Recurrente
{
    /**
     * @var integer
     */
    #[ORM\Column(name: 'id', type: 'integer')]
    #[ORM\Id]
    #[ORM\GeneratedValue(strategy: 'AUTO')]
    private $id;

    #[ORM\ManyToOne(targetEntity: 'Game')]
    private ?\App\Entity\Game $game = null;

    #[ORM\OneToMany(targetEntity: 'RecurrenteRole', mappedBy: 'recurrente')]
    private Collection $roles;


    /**
     * @var float
     */
    #[ORM\Column(name: 'prix', type: 'float')]
    private $prix;

    /**
     * @var string
     */
    #[ORM\Column(name: 'titre', type: 'string', length: 255)]
    private $titre;


    /**
     * Get id
     *
     * @return integer
     */
    public function getId()
    {
        return $this->id;
    }

    /**
     * Set prix
     *
     * @param float $prix
     */
    public function setPrix($prix): static
    {
        $this->prix = $prix;

        return $this;
    }

    /**
     * Get prix
     *
     * @return float
     */
    public function getPrix()
    {
        return $this->prix;
    }

    /**
     * Set titre
     *
     * @param string $titre
     */
    public function setTitre($titre): static
    {
        $this->titre = $titre;

        return $this;
    }

    /**
     * Get titre
     *
     * @return string
     */
    public function getTitre()
    {
        return $this->titre;
    }

    /**
     * Set game
     *
     */
    public function setGame(\App\Entity\Game $game = null): static
    {
        $this->game = $game;

        return $this;
    }

    /**
     * Get game
     *
     * @return \App\Entity\Game
     */
    public function getGame()
    {
        return $this->game;
    }
    /**
     * Constructor
     */
    public function __construct()
    {
        $this->roles = new \Doctrine\Common\Collections\ArrayCollection();
    }

    /**
     * Add roles
     *
     */
    public function addRole(\App\Entity\RecurrenteRole $roles): static
    {
        $this->roles[] = $roles;

        return $this;
    }

    /**
     * Remove roles
     */
    public function removeRole(\App\Entity\RecurrenteRole $roles): void
    {
        $this->roles->removeElement($roles);
    }

    /**
     * Get roles
     *
     * @return \Doctrine\Common\Collections\Collection
     */
    public function getRoles()
    {
        return $this->roles;
    }
}
