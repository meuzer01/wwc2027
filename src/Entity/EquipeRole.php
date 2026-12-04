<?php

namespace App\Entity;

use Doctrine\ORM\Mapping as ORM;

/**
 * EquipeRole
 */
#[ORM\Entity(repositoryClass: 'App\Repository\EquipeRoleRepository')]
#[ORM\Table]
class EquipeRole
{
    /**
     * @var integer
     */
    #[ORM\Column(name: 'id', type: 'integer')]
    #[ORM\Id]
    #[ORM\GeneratedValue(strategy: 'AUTO')]
    private $id;

    #[ORM\Column(name: 'nbCDD', type: 'integer')]
    private int $nbCDD = 1;

    #[ORM\Column(name: 'nbEmbaucheFreelance', type: 'integer')]
    private int $nbEmbaucheFreelance = 0;

    #[ORM\Column(name: 'nbEmbaucheCDD', type: 'integer')]
    private int $nbEmbaucheCDD = 0;

    #[ORM\Column(name: 'nbFreelance', type: 'integer')]
    private int $nbFreelance = 0; //todo: inutile ?
    #[ORM\ManyToOne(targetEntity: 'Equipe', inversedBy: 'roles')]
    private ?\App\Entity\Equipe $equipe = null;

    #[ORM\ManyToOne(targetEntity: 'Role')]
    private ?\App\Entity\Role $role = null;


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
     *
     * @return Equipe
     */
    public function getEquipe()
    {
        return $this->equipe;
    }

    /**
     * Set role
     *
     */
    public function setRole(Role $role = null): static
    {
        $this->role = $role;

        return $this;
    }

    /**
     * Get role
     *
     * @return Role
     */
    public function getRole()
    {
        return $this->role;
    }

    /**
     * Set nbCDD
     *
     * @param integer $nbCDD
     */
    public function setNbCDD($nbCDD): static
    {
        $this->nbCDD = $nbCDD;

        return $this;
    }

    /**
     * Get nbCDD
     *
     * @return integer
     */
    public function getNbCDD()
    {
        return $this->nbCDD;
    }

    /**
     * Set nbFreelance
     *
     * @param integer $nbFreelance
     */
    public function setNbFreelance($nbFreelance): static
    {
        $this->nbFreelance = $nbFreelance;

        return $this;
    }

    /**
     * Get nbFreelance
     *
     * @return integer
     */
    public function getNbFreelance()
    {
        return $this->nbFreelance;
    }

    /**
     * Set nbEmbaucheFreelance
     *
     * @param integer $nbEmbaucheFreelance
     */
    public function setNbEmbaucheFreelance($nbEmbaucheFreelance): static
    {
        $this->nbEmbaucheFreelance = $nbEmbaucheFreelance;

        return $this;
    }

    /**
     * Get nbEmbaucheFreelance
     *
     * @return integer
     */
    public function getNbEmbaucheFreelance()
    {
        return $this->nbEmbaucheFreelance;
    }

    /**
     * Set nbEmbaucheCDD
     *
     * @param integer $nbEmbaucheCDD
     */
    public function setNbEmbaucheCDD($nbEmbaucheCDD): static
    {
        $this->nbEmbaucheCDD = $nbEmbaucheCDD;

        return $this;
    }

    /**
     * Get nbEmbaucheCDD
     *
     * @return integer
     */
    public function getNbEmbaucheCDD()
    {
        return $this->nbEmbaucheCDD;
    }
}
