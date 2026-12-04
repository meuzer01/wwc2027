<?php

namespace App\Entity;

use Doctrine\Common\Collections\ArrayCollection;
use Doctrine\Common\Collections\Collection;
use Doctrine\ORM\Mapping as ORM;

/**
 * Proposition
 */
#[ORM\Entity(repositoryClass: 'App\Repository\PropositionRepository')]
#[ORM\Table]
class Proposition
{
    /**
     * @var integer
     */
    #[ORM\Column(name: 'id', type: 'integer')]
    #[ORM\Id]
    #[ORM\GeneratedValue(strategy: 'AUTO')]
    private $id;

    #[ORM\Column(name: 'prix', type: 'float')]
    private int $prix = 0;

    #[ORM\Column(name: 'etatproposition', type: 'string', length: 1)]
    private string $etatproposition = 'R';

    /**
     * @var string
     */
    #[ORM\Column(name: 'commentaire', type: 'text', nullable: true)]
    private $commentaire;

    #[ORM\ManyToOne(targetEntity: 'TypeProjet')]
    private ?\App\Entity\TypeProjet $typeprojet = null;

    #[ORM\OneToMany(targetEntity: 'UtiliserRole', mappedBy: 'proposition', cascade: ['remove'])]
    private Collection $utiliseRoles;

    #[ORM\OneToMany(targetEntity: 'PropositionCritere', mappedBy: 'proposition', cascade: ['remove'])]
    private Collection $utiliseCriteres;

    #[ORM\Column(name: 'decline', type: 'boolean')]
    private bool $decline = false;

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
     * Set prix
     *
     * @param double $prix
     */
    public function setPrix($prix): static
    {
        $this->prix = $prix;

        return $this;
    }

    /**
     * Get prix
     *
     * @return double
     */
    public function getPrix()
    {
        return $this->prix;
    }

    /**
     * Set etatproposition
     *
     *
     */
    public function setEtatproposition(string $etatproposition): static
    {
        $this->etatproposition = $etatproposition;

        return $this;
    }

    /**
     * Get etatproposition
     */
    public function getEtatproposition(): string
    {
        return $this->etatproposition;
    }

    /**
     * Set commentaire
     *
     * @param string $commentaire
     */
    public function setCommentaire($commentaire): static
    {
        $this->commentaire = $commentaire;

        return $this;
    }

    /**
     * Get commentaire
     *
     * @return string
     */
    public function getCommentaire()
    {
        return $this->commentaire;
    }

    /**
     * Set periode
     *
     * @param integer $periode
     */
    public function setPeriode($periode): static
    {
        $this->periode = $periode;

        return $this;
    }

    /**
     * Get periode
     *
     * @return integer
     */
    public function getPeriode()
    {
        return $this->periode;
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
     */
    public function getEquipe(): \App\Entity\Equipe
    {
        return $this->equipe;
    }

    /**
     * Set offre
     *
     */
    public function setOffre(Offre $offre = null): static
    {
        $this->offre = $offre;

        return $this;
    }

    /**
     * Get offre
     */
    public function getOffre(): ?Offre
    {
        return $this->offre;
    }
    /**
     * Constructor
     * @param int $periode
     */
    public function __construct(
        #[ORM\ManyToOne(targetEntity: 'Equipe', inversedBy: 'propositions')]
    private Equipe $equipe,
        #[ORM\Column(name: 'periode', type: 'integer')]
    private $periode,
        #[ORM\ManyToOne(targetEntity: 'Offre', fetch: 'EAGER')]
    private ?Offre $offre) //cast equipe
    {
        $this->utiliseRoles = new ArrayCollection();
        $this->utiliseCriteres = new ArrayCollection();
    }

    /**
     * Add utiliseRoles
     *
     */
    public function addUtiliseRole(\App\Entity\UtiliserRole $utiliseRoles): static
    {
        $this->utiliseRoles[] = $utiliseRoles;

        return $this;
    }

    /**
     * Remove utiliseRoles
     */
    public function removeUtiliseRole(\App\Entity\UtiliserRole $utiliseRoles): void
    {
        $this->utiliseRoles->removeElement($utiliseRoles);
    }

    /**
     * Get utiliseRoles
     *
     * @return \Doctrine\Common\Collections\Collection
     */
    public function getUtiliseRoles()
    {
        return $this->utiliseRoles;
    }

    /**
     * Add utiliseCriteres
     *
     */
    public function addUtiliseCritere(\App\Entity\PropositionCritere $utiliseCriteres): static
    {
        $this->utiliseCriteres[] = $utiliseCriteres;

        return $this;
    }

    /**
     * Remove utiliseCriteres
     */
    public function removeUtiliseCritere(\App\Entity\PropositionCritere $utiliseCriteres): void
    {
        $this->utiliseCriteres->removeElement($utiliseCriteres);
    }

    /**
     * Get utiliseCriteres
     *
     * @return \Doctrine\Common\Collections\Collection
     */
    public function getUtiliseCriteres()
    {
        return $this->utiliseCriteres;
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
     * Set decline
     *
     * @param boolean $decline
     */
    public function setDecline($decline): static
    {
        $this->decline = $decline;

        return $this;
    }

    /**
     * Get decline
     *
     * @return boolean
     */
    public function getDecline()
    {
        return $this->decline;
    }

    public function getJson($role = ''): array {
        return [
            'id' => $this->getId(),
            'equipe' => $this->getEquipe()->getId(),
            'decline' => $this->getDecline(),
            'prix' => $this->getPrix(),
            'offre' => $this->getOffre()?->getId(),
            'typeprojet' => $this->getTypeprojet() !== null ? $this->getTypeprojet()->getLibelle() : '',
            'typeprojetid' => $this->getTypeprojet()!== null ? $this->getTypeprojet()->getId() : '',
            'role' => $role
        ];
    }
}
