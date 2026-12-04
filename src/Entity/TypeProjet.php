<?php

namespace App\Entity;

use Doctrine\ORM\Mapping as ORM;

/**
 * TypeProjet
 */
#[ORM\Entity(repositoryClass: 'App\Repository\TypeProjetRepository')]
#[ORM\Table]
class TypeProjet implements \Stringable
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

    public function __toString(): string
    {
        return $this->getLibelle();
    }
}
