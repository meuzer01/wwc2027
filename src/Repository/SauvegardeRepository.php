<?php

namespace App\Repository;

use App\Entity\Game;
use App\Entity\Sauvegarde;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\Persistence\ManagerRegistry;

class SauvegardeRepository extends ServiceEntityRepository
{
    public function __construct(ManagerRegistry $registry)
    {
        parent::__construct($registry, Sauvegarde::class);
    }

    /** Sauvegarde la plus récente de la partie (celle vers laquelle on revient). */
    public function derniere(Game $game): ?Sauvegarde
    {
        return $this->findOneBy(['game' => $game], ['id' => 'DESC']);
    }

    /** Supprime les sauvegardes les plus anciennes pour n'en garder que $aGarder. */
    public function purger(Game $game, int $aGarder): void
    {
        $ids = $this->createQueryBuilder('s')
            ->select('s.id')
            ->where('s.game = :game')
            ->setParameter('game', $game)
            ->orderBy('s.id', 'DESC')
            ->setFirstResult($aGarder)
            ->getQuery()
            ->getSingleColumnResult();

        if ($ids !== []) {
            $this->createQueryBuilder('s')
                ->delete()
                ->where('s.id IN (:ids)')
                ->setParameter('ids', $ids)
                ->getQuery()
                ->execute();
        }
    }

    public function supprimerTout(Game $game): void
    {
        $this->createQueryBuilder('s')
            ->delete()
            ->where('s.game = :game')
            ->setParameter('game', $game)
            ->getQuery()
            ->execute();
    }
}
