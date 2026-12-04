<?php

namespace App\Entity;

use Doctrine\ORM\Mapping as ORM;

/**
 * Role
 */
#[ORM\Entity(repositoryClass: 'App\Repository\RoleRepository')]
#[ORM\Table]
class Role
{
    /**
     * @var integer
     */
    #[ORM\Column(name: 'id', type: 'integer')]
    #[ORM\Id]
    #[ORM\GeneratedValue(strategy: 'AUTO')]
    private $id;

    /**
     * @var string
     */
    #[ORM\Column(name: 'libelle', type: 'string', length: 100)]
    private $libelle;

    #[ORM\Column(name: 'salaireCDD', type: 'float')]
    private int $salaireCDD = 0;

    #[ORM\Column(name: 'salaireFreelance', type: 'float')]
    private int $salaireFreelance = 0;

    #[ORM\ManyToOne(targetEntity: 'Game')]
    private ?\App\Entity\Game $game = null;

    public function __construct(Game $game)
    {
        $this->setGame($game);
    }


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
     * Set libelle
     *
     * @param string $libelle
     */
    public function setLibelle($libelle): static
    {
        $this->libelle = $libelle;

        return $this;
    }

    /**
     * Get libelle
     *
     * @return string
     */
    public function getLibelle()
    {
        return $this->libelle;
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
     * Set salaireCDD
     *
     * @param \double $salaireCDD
     */
    public function setSalaireCDD($salaireCDD): static
    {
        $this->salaireCDD = $salaireCDD;

        return $this;
    }

    /**
     * Get salaireCDD
     *
     * @return \double
     */
    public function getSalaireCDD()
    {
        return $this->salaireCDD;
    }

    /**
     * Set salaireFreelance
     *
     * @param \double $salaireFreelance
     */
    public function setSalaireFreelance($salaireFreelance): static
    {
        $this->salaireFreelance = $salaireFreelance;

        return $this;
    }

    /**
     * Get salaireFreelance
     *
     * @return \double
     */
    public function getSalaireFreelance()
    {
        return $this->salaireFreelance;
    }
}
