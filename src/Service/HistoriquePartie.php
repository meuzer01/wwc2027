<?php

namespace App\Service;

use App\Entity\Game;
use App\Entity\Sauvegarde;
use App\Repository\SauvegardeRepository;
use Doctrine\DBAL\Connection;
use Doctrine\ORM\EntityManagerInterface;

/**
 * Historique d'une partie : instantanés pris à chaque changement d'étape, pour permettre
 * au maître de revenir à l'étape précédente.
 *
 * L'instantané contient les lignes brutes de toutes les tables modifiées pendant le jeu
 * (finances et effectifs des équipes, réponses aux offres, affectations, offres visibles,
 * médailles...). Restaurer revient à remettre ces lignes telles quelles : aucun calcul
 * n'est « défait », on retrouve exactement les chiffres de l'époque.
 */
class HistoriquePartie
{
    /** 2 mois complets de 5 étapes */
    public const NB_SAUVEGARDES = 10;

    /** Colonnes de la table game qui évoluent pendant la partie */
    private const COLONNES_GAME = ['periode', 'phase', 'pause', 'timenext'];

    public function __construct(
        private EntityManagerInterface $entityManager,
        private SauvegardeRepository $sauvegardeRepository
    ) {
    }

    /**
     * Enregistre l'état actuel de la partie (à appeler juste avant de quitter une étape).
     */
    public function sauvegarder(Game $game): Sauvegarde
    {
        // Les modifications en attente (saisies déjà en mémoire) doivent être en base
        $this->entityManager->flush();

        $sauvegarde = new Sauvegarde($game, $game->getPeriode(), $game->getPhase(), $this->lireEtat($game));
        $this->entityManager->persist($sauvegarde);
        $this->entityManager->flush();

        $this->sauvegardeRepository->purger($game, self::NB_SAUVEGARDES);

        return $sauvegarde;
    }

    public function derniereSauvegarde(Game $game): ?Sauvegarde
    {
        return $this->sauvegardeRepository->derniere($game);
    }

    /**
     * Remet la partie dans l'état de la dernière sauvegarde, puis supprime cette sauvegarde
     * (un nouveau retour arrière ira donc encore une étape plus loin).
     *
     * @return Sauvegarde|null la sauvegarde restaurée, null s'il n'y en a pas
     */
    public function restaurerDerniere(Game $game): ?Sauvegarde
    {
        $sauvegarde = $this->sauvegardeRepository->derniere($game);
        if ($sauvegarde === null) {
            return null;
        }

        $connexion = $this->entityManager->getConnection();
        $connexion->transactional(function (Connection $connexion) use ($game, $sauvegarde) {
            $this->ecrireEtat($connexion, $game->getId(), $sauvegarde->getDonnees());
            $connexion->delete('sauvegarde', ['id' => $sauvegarde->getId()]);
        });

        // Les entités chargées en mémoire ne reflètent plus la base
        $this->entityManager->clear();

        return $sauvegarde;
    }

    public function viderHistorique(Game $game): void
    {
        $this->sauvegardeRepository->supprimerTout($game);
    }

    // -------------------------------------------------------------------------

    private function lireEtat(Game $game): array
    {
        $c = $this->entityManager->getConnection();
        $gameId = $game->getId();

        $equipes = $c->fetchAllAssociative('SELECT * FROM equipe WHERE game_id = ?', [$gameId]);
        $idsEquipes = array_column($equipes, 'id');

        $propositions = $this->lignes($c, 'proposition', 'equipe_id', $idsEquipes);
        $idsPropositions = array_column($propositions, 'id');

        return [
            'game' => $c->fetchAssociative(
                'SELECT '.implode(', ', self::COLONNES_GAME).' FROM game WHERE id = ?',
                [$gameId]
            ),
            'equipe' => $equipes,
            'equipe_role' => $this->lignes($c, 'equipe_role', 'equipe_id', $idsEquipes),
            'offre' => $c->fetchAllAssociative('SELECT id, visible FROM offre WHERE game_id = ?', [$gameId]),
            'proposition' => $propositions,
            'utiliser_role' => $this->lignes($c, 'utiliser_role', 'proposition_id', $idsPropositions),
            'proposition_critere' => $this->lignes($c, 'proposition_critere', 'proposition_id', $idsPropositions),
            'medaille_equipe' => $this->lignes($c, 'medaille_equipe', 'equipe_id', $idsEquipes),
            'penalite' => $this->lignes($c, 'penalite', 'equipe_id', $idsEquipes),
        ];
    }

    private function ecrireEtat(Connection $c, int $gameId, array $etat): void
    {
        // 1. La partie : mois, étape, pause, fin d'étape
        $c->update('game', $etat['game'], ['id' => $gameId]);

        // 2. Les équipes : mise à jour ligne par ligne (elles restent liées à leurs joueurs)
        foreach ($etat['equipe'] as $ligne) {
            $id = $ligne['id'];
            unset($ligne['id']);
            $c->update('equipe', $ligne, ['id' => $id]);
        }
        $idsEquipes = array_column($etat['equipe'], 'id');

        // 3. Visibilité des offres
        foreach ($etat['offre'] as $ligne) {
            $c->update('offre', ['visible' => $ligne['visible']], ['id' => $ligne['id']]);
        }

        // 4. Tables recréées à l'identique : on supprime l'état actuel (enfants d'abord)...
        $idsPropositionsActuelles = $idsEquipes === [] ? [] : $c->fetchFirstColumn(
            'SELECT id FROM proposition WHERE equipe_id IN (?)',
            [$idsEquipes],
            [Connection::PARAM_INT_ARRAY]
        );
        $this->supprimer($c, 'utiliser_role', 'proposition_id', $idsPropositionsActuelles);
        $this->supprimer($c, 'proposition_critere', 'proposition_id', $idsPropositionsActuelles);
        $this->supprimer($c, 'proposition', 'equipe_id', $idsEquipes);
        $this->supprimer($c, 'equipe_role', 'equipe_id', $idsEquipes);
        $this->supprimer($c, 'medaille_equipe', 'equipe_id', $idsEquipes);
        if (isset($etat['penalite'])) {
            $this->supprimer($c, 'penalite', 'equipe_id', $idsEquipes);
        } elseif ($idsEquipes !== []) {
            // Sauvegarde antérieure au journal des pénalités : on retire ce qui a été calculé après ce moment
            $c->executeStatement(
                'DELETE FROM penalite WHERE equipe_id IN (?) AND periode >= ?',
                [$idsEquipes, ($etat['game']['phase'] ?? '') === '3' ? (int) $etat['game']['periode'] + 1 : (int) $etat['game']['periode']],
                [Connection::PARAM_INT_ARRAY, \PDO::PARAM_INT]
            );
        }

        // ... puis on réinsère les lignes sauvegardées, avec leurs identifiants d'origine (parents d'abord)
        foreach (['proposition', 'utiliser_role', 'proposition_critere', 'equipe_role', 'medaille_equipe', 'penalite'] as $table) {
            foreach ($etat[$table] ?? [] as $ligne) {
                $c->insert($table, $ligne);
            }
        }
    }

    private function lignes(Connection $c, string $table, string $colonne, array $ids): array
    {
        if ($ids === []) {
            return [];
        }

        return $c->fetchAllAssociative(
            "SELECT * FROM $table WHERE $colonne IN (?) ORDER BY id",
            [$ids],
            [Connection::PARAM_INT_ARRAY]
        );
    }

    private function supprimer(Connection $c, string $table, string $colonne, array $ids): void
    {
        if ($ids !== []) {
            $c->executeStatement("DELETE FROM $table WHERE $colonne IN (?)", [$ids], [Connection::PARAM_INT_ARRAY]);
        }
    }
}
