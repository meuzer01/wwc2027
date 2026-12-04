<?php

namespace App\Entity;

use Doctrine\Common\Collections\Collection;
use Doctrine\ORM\Mapping as ORM;

/**
 * MedailleEquipe
 */
#[ORM\Entity(repositoryClass: 'App\Repository\MedailleEquipeRepository')]
#[ORM\Table]
class MedailleEquipe
{
    /**
     * @var integer
     */
    #[ORM\Column(name: 'id', type: 'integer')]
    #[ORM\Id]
    #[ORM\GeneratedValue(strategy: 'AUTO')]
    private $id;

    #[ORM\ManyToOne(inversedBy: 'medailles')]
    private Medaille $medaille;

    #[ORM\ManyToOne(inversedBy: 'medailles')]
    private Equipe $equipe;

    public function __construct(
        Equipe $equipe,
        Medaille $medaille,
        #[ORM\Column(type: 'integer')]
        private $periode
    )
    {
        $this->equipe = $equipe;
        $this->medaille = $medaille;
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
     * Set equipe
     *
     */
    public function setEquipe(Equipe $equipe = null): static
    {
        $this->equipe = $equipe;

        return $this;
    }

    /**
     * Get equipe
     */
    public function getEquipe(): \App\Entity\Equipe
    {
        return $this->equipe;
    }

    /**
     * Set medailles
     *
     */
    public function setMedaille(Medaille $medaille = null): static
    {
        $this->medaille = $medaille;

        return $this;
    }

    /**
     * Get medailles
     */
    public function getMedaille(): \App\Entity\Medaille
    {
        return $this->medaille;
    }

    public function getPeriode(): ?int
    {
        return $this->periode;
    }

    public function setPeriode(int $periode): self
    {
        $this->periode = $periode;

        return $this;
    }
}
