<?php

namespace App\Service;

use App\Entity\Equipe;
use App\Entity\Game;
use App\Entity\MedailleEquipe;
use App\Entity\Sauvegarde;
use App\MesClasses\MyEquipe;
use App\Repository\EquipeRepository;
use App\Repository\MedailleRepository;
use App\Repository\OffreRepository;
use Doctrine\ORM\EntityManagerInterface;

/**
 * Enchaînement des étapes d'un mois : 1A → 1B → 2A → 2B → 3 → 1A (mois suivant)...
 *
 * Tous les traitements liés à un changement d'étape (calcul de fin de mois, médailles,
 * nouveau mois, offres masquées...) sont faits ICI, une seule fois, au moment où le maître
 * clique sur « Suivant ». Les pages d'affichage des étapes ne modifient plus rien : un
 * rechargement de page (F5) ne peut donc plus recompter un mois.
 */
class GestionPhases
{
    /** Étapes d'un mois, dans l'ordre (chaînes : attention, PHP convertit la clé '3' en entier) */
    public const ETAPES = ['1a', '1b', '2a', '2b', '3'];

    /** Étape suivante de chaque étape */
    public const SUIVANTE = ['1a' => '1b', '1b' => '2a', '2a' => '2b', '2b' => '3', '3' => '1a'];

    /** Étapes pendant lesquelles les joueurs sont en pause */
    private const EN_PAUSE = ['1a' => true, '1b' => false, '2a' => true, '2b' => false, '3' => false];

    public const LIBELLES = [
        '1a' => 'Phase 1A (appel d\'offres)',
        '1b' => 'Phase 1B (propositions des joueurs)',
        '2a' => 'Phase 2A (résultats de la consultation)',
        '2b' => 'Phase 2B (affectation des ressources)',
        '3' => 'Phase 3 (résultats du mois)',
    ];

    public function __construct(
        private EntityManagerInterface $entityManager,
        private HistoriquePartie $historique,
        private EquipeRepository $equipeRepository,
        private OffreRepository $offreRepository,
        private MedailleRepository $medailleRepository,
        private MyEquipe $myEquipe
    ) {
    }

    /**
     * Passe à l'étape $etape.
     *
     * @return bool true si l'étape a changé, false si la partie y était déjà
     *              (double clic sur « Suivant ») : rien n'est refait dans ce cas.
     *
     * @throws \DomainException si $etape n'est pas l'étape qui suit l'étape actuelle
     */
    public function avancer(Game $game, string $etape, int $dureeMinutes): bool
    {
        if ((string) $game->getPhase() === $etape) {
            return false;
        }
        $attendue = self::SUIVANTE[(string) $game->getPhase()] ?? null;
        if ($etape !== $attendue) {
            throw new \DomainException(sprintf(
                'Impossible de passer de l\'étape %s à l\'étape %s.', $game->getPhase(), $etape
            ));
        }

        $this->entityManager->wrapInTransaction(function () use ($game, $etape, $dureeMinutes) {
            // 1. On mémorise l'état de fin de l'étape qu'on quitte (saisies des joueurs comprises)
            $this->historique->sauvegarder($game);

            // 2. Traitements propres à l'étape qui commence
            if ($etape === '3') {
                $this->calculerFinDeMois($game);
            } elseif ($etape === '1a') {
                $game->incPeriode();
                // Nouveau mois : les offres du mois précédent ne sont plus proposées
                foreach ($this->offreRepository->findBy(['game' => $game->getId()]) as $offre) {
                    $offre->setVisible(false);
                }
            }

            $game->setPhase($etape);
            $game->setPause(self::EN_PAUSE[$etape]);
            $game->demarrerPhase($dureeMinutes);
            $this->entityManager->flush();
        });

        return true;
    }

    /**
     * Revient à l'étape précédente : la partie retrouve exactement l'état qu'elle avait
     * à la fin de cette étape (chiffres, saisies, offres, médailles).
     *
     * @return Sauvegarde|null l'étape restaurée, null s'il n'y a plus d'historique
     */
    public function reculer(Game $game, int $dureeMinutes): ?Sauvegarde
    {
        $gameId = $game->getId();
        $sauvegarde = $this->historique->restaurerDerniere($game);
        if ($sauvegarde === null) {
            return null;
        }

        // L'étape restaurée repart pour la durée choisie par le maître
        $game = $this->entityManager->find(Game::class, $gameId);
        $game->demarrerPhase($dureeMinutes);
        $this->entityManager->flush();

        return $sauvegarde;
    }

    /**
     * Calcul de fin de mois (comptes de chaque équipe) et attribution des médailles du mois.
     * Repris de l'ancienne page « phase 3 », qui le relançait à chaque affichage.
     */
    private function calculerFinDeMois(Game $game): void
    {
        /** @var Equipe[] $equipes */
        $equipes = $this->equipeRepository->findBy(['game' => $game->getId()]);
        $criteres = ['ca', 'nbemployes', 'resultat', 'projets'];

        $stats = [];
        $meilleurs = array_fill_keys($criteres, 0);
        foreach ($equipes as $equipe) {
            $this->myEquipe->setEquipe($equipe);
            $this->myEquipe->lancerCalcul($game);
            foreach ($criteres as $critere) {
                $stats[$equipe->getId()][$critere] = $this->myEquipe->getStats()[$critere];
                if ($stats[$equipe->getId()][$critere] > $meilleurs[$critere]) {
                    $meilleurs[$critere] = $stats[$equipe->getId()][$critere];
                }
            }
        }

        $medailles = $this->medailleRepository->findArrayCle();
        foreach ($equipes as $equipe) {
            foreach ($criteres as $critere) {
                if (isset($medailles[$critere]) && $stats[$equipe->getId()][$critere] === $meilleurs[$critere]) {
                    $this->entityManager->persist(new MedailleEquipe($equipe, $medailles[$critere], $game->getPeriode()));
                }
            }
        }
    }
}
