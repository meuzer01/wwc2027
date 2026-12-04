<?php

namespace App\Entity;

use Doctrine\ORM\Mapping as ORM;

/**
 * NecessiterRole
 */
#[ORM\Entity(repositoryClass: 'App\Repository\NecessiterRoleRepository')]
#[ORM\Table]
class NecessiterRole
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

    #[ORM\ManyToOne(targetEntity: 'Offre', inversedBy: 'necessiteRoles')]
    private ?\App\Entity\Offre $offre = null;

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
}
