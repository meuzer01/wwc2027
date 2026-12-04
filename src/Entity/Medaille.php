<?php

namespace App\Entity;

use Doctrine\Common\Collections\ArrayCollection;
use Doctrine\Common\Collections\Collection;
use Doctrine\DBAL\Types\Types;
use Doctrine\ORM\Mapping as ORM;

/**
 * Medaille
 */
#[ORM\Entity(repositoryClass: 'App\Repository\MedailleRepository')]
#[ORM\Table]
class Medaille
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
    #[ORM\Column(name: 'nom', type: 'string', length: 255)]
    private $nom;

    /**
     * @var string
     */
    #[ORM\Column(name: 'image', type: 'string', length: 255)]
    private $image;

    /**
     * @var string
     */
    #[ORM\Column(name: 'description', type: 'text')]
    private $description;

    #[ORM\Column(type: 'string', length: 20)]
    private ?string $cle = null;

    #[ORM\OneToMany(targetEntity: 'MedailleEquipe', mappedBy: 'medaille')]
    private Collection $medailles;

    public function __construct()
    {
        $this->medailles = new ArrayCollection();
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
     * Set nom
     *
     * @param string $nom
     */
    public function setNom($nom): static
    {
        $this->nom = $nom;

        return $this;
    }

    /**
     * Get nom
     *
     * @return string
     */
    public function getNom()
    {
        return $this->nom;
    }

    /**
     * Set image
     *
     * @param string $image
     */
    public function setImage($image): static
    {
        $this->image = $image;

        return $this;
    }

    /**
     * Get image
     *
     * @return string
     */
    public function getImage()
    {
        return $this->image;
    }

    /**
     * Set description
     *
     * @param string $description
     */
    public function setDescription($description): static
    {
        $this->description = $description;

        return $this;
    }

    /**
     * Get description
     *
     * @return string
     */
    public function getDescription()
    {
        return $this->description;
    }

    public function getCle(): ?string
    {
        return $this->cle;
    }

    public function setCle(string $cle): self
    {
        $this->cle = $cle;

        return $this;
    }

    /**
     * @return Collection<int, MedailleEquipe>
     */
    public function getMedailles(): Collection
    {
        return $this->medailles;
    }

    public function addMedaille(MedailleEquipe $medaille): static
    {
        if (!$this->medailles->contains($medaille)) {
            $this->medailles->add($medaille);
            $medaille->setMedaille($this);
        }

        return $this;
    }

    public function removeMedaille(MedailleEquipe $medaille): static
    {
        if ($this->medailles->removeElement($medaille)) {
            // set the owning side to null (unless already changed)
            if ($medaille->getMedaille() === $this) {
                $medaille->setMedaille(null);
            }
        }

        return $this;
    }
}
