<?php

namespace App\Entity;

use Doctrine\ORM\Mapping as ORM;

/**
 * OffreCritere
 */
#[ORM\Entity(repositoryClass: 'App\Repository\OffreCritereRepository')]
#[ORM\Table]
class OffreCritere
{
    /**
     * @var integer
     */
    #[ORM\Column(name: 'id', type: 'integer')]
    #[ORM\Id]
    #[ORM\GeneratedValue(strategy: 'AUTO')]
    private $id;

    /**
     * @var integer
     */
    #[ORM\Column(name: 'nb', type: 'integer')]
    private $nb;

    #[ORM\ManyToOne(targetEntity: 'Offre')]
    private ?\App\Entity\Offre $offre = null;

    #[ORM\ManyToOne(targetEntity: 'Critere')]
    private ?\App\Entity\Critere $critere = null;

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
     * Set nb
     *
     * @param integer $nb
     */
    public function setNb($nb): static
    {
        $this->nb = $nb;

        return $this;
    }

    /**
     * Get nb
     *
     * @return integer
     */
    public function getNb()
    {
        return $this->nb;
    }

    /**
     * Set offre
     *
     */
    public function setOffre(\App\Entity\Offre $offre = null): static
    {
        $this->offre = $offre;

        return $this;
    }

    /**
     * Get offre
     *
     * @return \App\Entity\Offre
     */
    public function getOffre()
    {
        return $this->offre;
    }

    /**
     * Set critere
     *
     */
    public function setCritere(\App\Entity\Critere $critere = null): static
    {
        $this->critere = $critere;

        return $this;
    }

    /**
     * Get critere
     *
     * @return \App\Entity\Critere
     */
    public function getCritere()
    {
        return $this->critere;
    }
}
