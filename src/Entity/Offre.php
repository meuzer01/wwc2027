<?php

namespace App\Entity;

use Doctrine\Common\Collections\Collection;
use Doctrine\DBAL\Types\Types;
use Doctrine\ORM\Mapping as ORM;
use Doctrine\Common\Collections\ArrayCollection;


/**
 * Offre
 */
#[ORM\Entity(repositoryClass: 'App\Repository\OffreRepository')]
#[ORM\Table]
class Offre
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
    #[ORM\Column(name: 'titre', type: 'string', length: 150)]
    private $titre;

    /**
     * @var string
     */
    #[ORM\Column(name: 'descriptioncourte', type: 'string', length: 255)]
    private $descriptioncourte;

    /**
     * @var string
     */
    #[ORM\Column(name: 'descriptionlongue', type: 'text')]
    private $descriptionlongue;

    /**
     * @var string
     */
    #[ORM\Column(name: 'prixmin', type: 'decimal')]
    private $prixmin;

    /**
     * @var string
     */
    #[ORM\Column(name: 'prixmax', type: 'decimal')]
    private $prixmax;

    #[ORM\Column(name: 'visible', type: 'boolean')]
    private bool $visible = false;

    /**
     * @var integer
     */
    #[ORM\Column(name: 'deadline', type: 'integer')]
    private $deadline;

    #[ORM\ManyToOne(targetEntity: 'Game')]
    private ?\App\Entity\Game $game = null;

    #[ORM\ManyToOne(targetEntity: 'TypeProjet')]
    private ?\App\Entity\TypeProjet $typeprojet = null;

    /**
     * @var string
     */
    #[ORM\Column(name: 'fichier', type: 'string', length: 255, nullable: true)]
    private $fichier;

    #[ORM\OneToMany(targetEntity: 'NecessiterRole', mappedBy: 'offre', cascade: ['remove', 'persist'])]
    private ?Collection $necessiteRoles;

    public function __construct(Game $game)
    {
        $this->necessiteRoles = new ArrayCollection();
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
     * Set titre
     *
     * @param string $titre
     */
    public function setTitre($titre): static
    {
        $this->titre = $titre;

        return $this;
    }

    /**
     * Get titre
     *
     * @return string
     */
    public function getTitre()
    {
        return $this->titre;
    }

    /**
     * Set descriptioncourte
     *
     * @param string $descriptioncourte
     */
    public function setDescriptioncourte($descriptioncourte): static
    {
        $this->descriptioncourte = $descriptioncourte;

        return $this;
    }

    /**
     * Get descriptioncourte
     *
     * @return string
     */
    public function getDescriptioncourte()
    {
        return $this->descriptioncourte;
    }

    /**
     * Set descriptionlongue
     *
     * @param string $descriptionlongue
     */
    public function setDescriptionlongue($descriptionlongue): static
    {
        $this->descriptionlongue = $descriptionlongue;

        return $this;
    }

    /**
     * Get descriptionlongue
     *
     * @return string
     */
    public function getDescriptionlongue()
    {
        return $this->descriptionlongue;
    }

    /**
     * Set prixmin
     *
     * @param string $prixmin
     */
    public function setPrixmin($prixmin): static
    {
        $this->prixmin = $prixmin;

        return $this;
    }

    /**
     * Get prixmin
     *
     * @return string
     */
    public function getPrixmin()
    {
        return $this->prixmin;
    }

    /**
     * Set prixmax
     *
     * @param string $prixmax
     */
    public function setPrixmax($prixmax): static
    {
        $this->prixmax = $prixmax;

        return $this;
    }

    /**
     * Get prixmax
     *
     * @return string
     */
    public function getPrixmax()
    {
        return $this->prixmax;
    }

    /**
     * Set visible
     *
     * @param boolean $visible
     */
    public function setVisible($visible): static
    {
        $this->visible = $visible;

        return $this;
    }

    /**
     * Get visible
     *
     * @return boolean
     */
    public function getVisible()
    {
        return $this->visible;
    }

    /**
     * Set deadline
     *
     * @param integer $deadline
     */
    public function setDeadline($deadline): static
    {
        $this->deadline = $deadline;

        return $this;
    }

    /**
     * Get deadline
     *
     * @return integer
     */
    public function getDeadline()
    {
        return $this->deadline;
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

    /**
     * Set typeprojet
     *
     */
    public function setTypeprojet(\App\Entity\TypeProjet $typeprojet = null): static
    {
        $this->typeprojet = $typeprojet;

        return $this;
    }

    /**
     * Get typeprojet
     *
     * @return \App\Entity\TypeProjet
     */
    public function getTypeprojet()
    {
        return $this->typeprojet;
    }

    /**
     * Add necessiteRoles
     *
     */
    public function addNecessiteRole(\App\Entity\NecessiterRole $necessiteRoles): static
    {
        if (!$this->necessiteRoles->contains($necessiteRoles)) {
            $this->necessiteRoles[] = $necessiteRoles;
            $necessiteRoles->setOffre($this);
        }

        return $this;
    }

    /**
     * Remove necessiteRoles
     */
    public function removeNecessiteRole(\App\Entity\NecessiterRole $necessiteRoles): self
    {
        if ($this->necessiteRoles->removeElement($necessiteRoles)) {
            if ($necessiteRoles->getOffre() === $this) {
                $necessiteRoles->setOffre(null);
            }
        }

        return $this;
    }

    /**
     * Get necessiteRoles
     *
     * @return \Doctrine\Common\Collections\Collection
     */
    public function getNecessiteRoles()
    {
        return $this->necessiteRoles;
    }

    /**
     * Set fichier
     *
     * @param string $fichier
     */
    public function setFichier($fichier): static
    {
        $this->fichier = $fichier;

        return $this;
    }

    /**
     * Get fichier
     *
     * @return string
     */
    public function getFichier()
    {
        return $this->fichier;
    }

    public function isVisible(): ?bool
    {
        return $this->visible;
    }
}
