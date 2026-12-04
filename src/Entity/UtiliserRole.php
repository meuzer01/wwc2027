<?php

namespace App\Entity;

use Doctrine\ORM\Mapping as ORM;

/**
 * UtiliserRole
 */
#[ORM\Entity(repositoryClass: 'App\Repository\UtiliserRoleRepository')]
#[ORM\Table]
class UtiliserRole
{
    /**
     * @var int
     */
    public $nbsalarie = 0;
    /**
     * @var int
     */
    public $nbfreelance = 0;
    /**
     * @var integer
     */
    #[ORM\Column(name: 'id', type: 'integer')]
    #[ORM\Id]
    #[ORM\GeneratedValue(strategy: 'AUTO')]
    private $id;

    #[ORM\Column(name: 'nbestime', type: 'integer')]
    private int $nbestime = 0;

    #[ORM\Column(name: 'nbfait', type: 'integer')]
    private int $nbfait = 0;

    #[ORM\Column(name: 'nbjourtravailprevu', type: 'integer')]
    private int $nbjourtravailprevu = 0; //nombre de jour de travail affecté sur la période
    #[ORM\ManyToOne(targetEntity: 'Proposition', inversedBy: 'utiliseRoles')]
    private ?\App\Entity\Proposition $proposition = null;

    #[ORM\ManyToOne(targetEntity: 'Role')]
    private ?\App\Entity\Role $role = null;

    public function __construct(Proposition $proposition, Role $role)
    {
        $this->setProposition($proposition);
        $this->setRole($role);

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
     * Set nbestime
     *
     *
     */
    public function setNbestime(int $nbestime): static
    {
        $this->nbestime = $nbestime;

        return $this;
    }

    /**
     * Get nbestime
     */
    public function getNbestime(): int
    {
        return $this->nbestime;
    }

    /**
     * Set nbfait
     *
     *
     */
    public function setNbfait(int $nbfait): static
    {
        $this->nbfait = $nbfait;

        return $this;
    }

    /**
     * Get nbfait
     */
    public function getNbfait(): int
    {
        return $this->nbfait;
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
     * Set nbjourtravailprevu
     *
     * @param integer $nbjourtravailprevu
     */
    public function setNbjourtravailprevu($nbjourtravailprevu): static
    {
        $this->nbjourtravailprevu = $nbjourtravailprevu;

        return $this;
    }

    /**
     * Get nbjourtravailprevu
     *
     * @return integer
     */
    public function getNbjourtravailprevu()
    {
        return $this->nbjourtravailprevu;
    }

    public function getJson(): array
    {
        return [
            'id'       => $this->getId(),
            'nbestime' => $this->getNbestime(),
            'nbfait'   => $this->getNbfait(),
            'nbjourtravailprevu' => $this->getNbjourtravailprevu(),
            'proposition'        => $this->getProposition()->getId(),
            'role' => $this->getRole()->getId()
        ];
    }

}
