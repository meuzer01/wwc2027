<?php

namespace App\Entity;

use Doctrine\ORM\Mapping as ORM;

/**
 * PropositionCritere
 */
#[ORM\Entity(repositoryClass: 'App\Repository\PropositionCritereRepository')]
#[ORM\Table]
class PropositionCritere
{
    /**
     * @var integer
     */
    #[ORM\Column(name: 'id', type: 'integer')]
    #[ORM\Id]
    #[ORM\GeneratedValue(strategy: 'AUTO')]
    private $id;

    #[ORM\Column(name: 'nb', type: 'integer')]
    private int $nb = 0;

    #[ORM\ManyToOne(targetEntity: 'Proposition', inversedBy: 'utiliseCriteres')]
    private ?\App\Entity\Proposition $proposition = null;

    #[ORM\ManyToOne(targetEntity: 'Critere')]
    private ?\App\Entity\Critere $critere = null;

    public function __construct(Proposition $proposition, Critere $critere)
    {
        $this->setProposition($proposition);
        $this->setCritere($critere);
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
     * Set nb
     *
     *
     */
    public function setNb(int $nb): static
    {
        $this->nb = $nb;

        return $this;
    }

    /**
     * Get nb
     */
    public function getNb(): int
    {
        return $this->nb;
    }

    /**
     * Set proposition
     *
     */
    public function setProposition(\App\Entity\Proposition $proposition = null): static
    {
        $this->proposition = $proposition;

        return $this;
    }

    /**
     * Get proposition
     *
     * @return \App\Entity\Proposition
     */
    public function getProposition()
    {
        return $this->proposition;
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
