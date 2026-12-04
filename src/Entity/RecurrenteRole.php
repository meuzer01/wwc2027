<?php

namespace App\Entity;

use Doctrine\ORM\Mapping as ORM;

/**
 * RecurrenteRole
 */
#[ORM\Entity(repositoryClass: 'App\Repository\RecurrenteRoleRepository')]
#[ORM\Table]
class RecurrenteRole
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
    #[ORM\Column(name: 'nbjour', type: 'integer')]
    private $nbjour;

    #[ORM\ManyToOne(targetEntity: 'Recurrente', inversedBy: 'roles')]
    private ?\App\Entity\Recurrente $recurrente = null;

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
     * Set nbjour
     *
     * @param integer $nbjour
     */
    public function setNbjour($nbjour): static
    {
        $this->nbjour = $nbjour;

        return $this;
    }

    /**
     * Get nbjour
     *
     * @return integer
     */
    public function getNbjour()
    {
        return $this->nbjour;
    }

    /**
     * Set role
     *
     */
    public function setRole(\App\Entity\Role $role = null): static
    {
        $this->role = $role;

        return $this;
    }

    /**
     * Get role
     *
     * @return \App\Entity\Role
     */
    public function getRole()
    {
        return $this->role;
    }

    /**
     * Set recurrente
     *
     */
    public function setRecurrente(\App\Entity\Recurrente $recurrente = null): static
    {
        $this->recurrente = $recurrente;

        return $this;
    }

    /**
     * Get recurrente
     *
     * @return \App\Entity\Recurrente
     */
    public function getRecurrente()
    {
        return $this->recurrente;
    }
}
