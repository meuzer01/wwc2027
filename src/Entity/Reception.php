<?php

namespace App\Entity;

use Doctrine\ORM\Mapping as ORM;

/**
 * Reception
 */
#[ORM\Entity(repositoryClass: 'App\Repository\ReceptionRepository')]
#[ORM\Table]
class Reception
{
    /**
     * @var integer
     */
    #[ORM\Column(name: 'id', type: 'integer')]
    #[ORM\Id]
    #[ORM\GeneratedValue(strategy: 'AUTO')]
    private $id;

    /**
     * @var \DateTime
     */
    #[ORM\Column(name: 'lu', type: 'datetime')]
    private $lu;

    #[ORM\ManyToOne(targetEntity: 'Equipe')]
    private ?\App\Entity\Equipe $equipe = null;

    #[ORM\ManyToOne(targetEntity: 'Message')]
    private ?\App\Entity\Message $message = null;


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
     * Set lu
     *
     * @param \DateTime $lu
     */
    public function setLu($lu): static
    {
        $this->lu = $lu;

        return $this;
    }

    /**
     * Get lu
     *
     * @return \DateTime
     */
    public function getLu()
    {
        return $this->lu;
    }

    /**
     * Set equipe
     *
     */
    public function setEquipe(\App\Entity\Equipe $equipe = null): static
    {
        $this->equipe = $equipe;

        return $this;
    }

    /**
     * Get equipe
     *
     * @return \App\Entity\Equipe
     */
    public function getEquipe()
    {
        return $this->equipe;
    }

    /**
     * Set message
     *
     */
    public function setMessage(\App\Entity\Message $message = null): static
    {
        $this->message = $message;

        return $this;
    }

    /**
     * Get message
     *
     * @return \App\Entity\Message
     */
    public function getMessage()
    {
        return $this->message;
    }
}
