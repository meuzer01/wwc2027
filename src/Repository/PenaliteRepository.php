<?php

namespace App\Repository;

use App\Entity\Game;
use App\Entity\Penalite;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\Persistence\ManagerRegistry;

/**
 * @extends ServiceEntityRepository<Penalite>
 */
class PenaliteRepository extends ServiceEntityRepository
{
    public function __construct(ManagerRegistry $registry)
    {
        parent::__construct($registry, Penalite::class);
    }

    /** @return Penalite[] toutes les pénalités de la partie, du plus ancien au plus récent */
    public function pourPartie(Game $game): array
    {
        return $this->createQueryBuilder('p')
            ->join('p.equipe', 'e')
            ->where('e.game = :game')
            ->setParameter('game', $game->getId())
            ->orderBy('p.periode', 'ASC')
            ->addOrderBy('e.nom', 'ASC')
            ->addOrderBy('p.id', 'ASC')
            ->getQuery()
            ->getResult();
    }

    /** @return Penalite[] */
    public function pourEquipeEtPeriode(int $equipeId, int $periode): array
    {
        return $this->findBy(['equipe' => $equipeId, 'periode' => $periode], ['id' => 'ASC']);
    }

    public function supprimerPourPartie(Game $game): void
    {
        $this->getEntityManager()->getConnection()->executeStatement(
            'DELETE p FROM penalite p INNER JOIN equipe e ON e.id = p.equipe_id WHERE e.game_id = ?',
            [$game->getId()]
        );
    }
}
