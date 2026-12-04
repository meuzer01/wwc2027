<?php

namespace App\Entity;

use Doctrine\ORM\Mapping as ORM;

/**
 * Surface
 */
#[ORM\Entity(repositoryClass: 'App\Repository\SurfaceRepository')]
#[ORM\Table]
class Surface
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

    /**
     * @var string
     */
    #[ORM\Column(name: 'description', type: 'string', length: 255)]
    private $description;

    /**
     * @var float
     */
    #[ORM\Column(name: 'tarif', type: 'float')]
    private $tarif;

    /**
     * @var integer
     */
    #[ORM\Column(name: 'capaciteMaximal', type: 'integer')]
    private $capaciteMaximal;

    /**
     * Surface constructor.
     *
     * @param $game
     */
    public function __construct(
        #[ORM\ManyToOne(targetEntity: 'Game', inversedBy: 'surfaces')]
        private $game
    )
    {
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
     * Set description
     *
     * @param string $description
     */
    public function setDescription($description): static
    {
        $this->description = $description;

        return $this;
    }

    /**
     * Get description
     *
     * @return string
     */
    public function getDescription()
    {
        return $this->description;
    }

    /**
     * Set tarif
     *
     * @param float $tarif
     */
    public function setTarif($tarif): static
    {
        $this->tarif = $tarif;

        return $this;
    }

    /**
     * Get tarif
     *
     * @return float
     */
    public function getTarif()
    {
        return $this->tarif;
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
     * Set capaciteMaximal
     *
     * @param integer $capaciteMaximal
     */
    public function setCapaciteMaximal($capaciteMaximal): static
    {
        $this->capaciteMaximal = $capaciteMaximal;

        return $this;
    }

    /**
     * Get capaciteMaximal
     *
     * @return integer
     */
    public function getCapaciteMaximal()
    {
        return $this->capaciteMaximal;
    }

    public function getDisplay(): string
    {
        return $this->libelle. ' ('.$this->tarif.' €) ';
    }
}
