<?php

namespace App\Entity;

use Doctrine\ORM\Mapping as ORM;

/**
 * Message
 */
#[ORM\Entity(repositoryClass: 'App\Repository\MessageRepository')]
#[ORM\Table]
class Message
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
    #[ORM\Column(name: 'message', type: 'text')]
    private $message;

    /**
     * @var \DateTime
     */
    #[ORM\Column(name: 'emission', type: 'time')]
    private $emission;

    #[ORM\ManyToOne(targetEntity: 'Game')]
    private ?\App\Entity\Game $game = null;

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
     * Set message
     *
     * @param string $message
     */
    public function setMessage($message): static
    {
        $this->message = $message;

        return $this;
    }

    /**
     * Get message
     *
     * @return string
     */
    public function getMessage()
    {
        return $this->message;
    }

    /**
     * Set emission
     *
     * @param \DateTime $emission
     */
    public function setEmission($emission): static
    {
        $this->emission = $emission;

        return $this;
    }

    /**
     * Get emission
     *
     * @return \DateTime
     */
    public function getEmission()
    {
        return $this->emission;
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
}
