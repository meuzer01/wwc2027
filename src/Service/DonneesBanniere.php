<?php

namespace App\Service;

use App\Entity\Equipe;
use App\Entity\Game;
use App\Entity\MedailleEquipe;
use App\Entity\NecessiterRole;
use App\Entity\Proposition;
use App\Entity\UtiliserRole;
use App\Repository\PropositionRepository;

/**
 * Données envoyées à la bannière 3D (/api/banniere) : nombres bruts, sans mise en forme,
 * pour que la bannière les mette en scène (piles de billets, tableau de bord, post-it...).
 */
class DonneesBanniere
{
    private const MOIS = ['Décembre', 'Janvier', 'Février', 'Mars', 'Avril', 'Mai', 'Juin', 'Juillet', 'Août', 'Septembre', 'Octobre', 'Novembre', 'Décembre'];

    public function __construct(private PropositionRepository $propositionRepository)
    {
    }

    public function pour(Equipe $equipe): array
    {
        $game = $equipe->getGame();

        return [
            'equipe' => (string) $equipe->getNom(),
            'periode' => $game->getPeriode(),
            'mois' => self::MOIS[$game->getPeriode()] ?? '',
            'etape' => (string) $game->getPhase(),
            'pause' => (bool) $game->getPause(),
            'fin' => $game->getFinPhaseTimestamp() ?? 0,
            'maintenant' => time(),

            // Mêmes valeurs que les indicateurs de la page joueur
            'tresorerie' => (float) $equipe->getTresorerieSoldeFinal(),
            'ca' => (float) $equipe->getCumulCa(),
            'resultat' => (float) $equipe->getTotalProduit() - (float) $equipe->getTotalCharge(),

            // Historique mois par mois (déjà enregistré pour les graphiques du jeu)
            'historiqueCa' => $this->serie($equipe->getGraphCa()),
            'historiqueResultat' => $this->serie($equipe->getGraphResultat()),

            'projets' => $this->projets($equipe, $game),
            'medailles' => $this->medailles($equipe),
        ];
    }

    /**
     * Projets attribués à l'équipe : client, avancement (jours faits / jours nécessaires),
     * livré ou non, et « en retard » s'il doit être rendu ce mois-ci sans assez de jours prévus.
     */
    private function projets(Equipe $equipe, Game $game): array
    {
        $resultat = [];
        $propositions = $this->propositionRepository->findBy(
            ['equipe' => $equipe->getId(), 'decline' => true, 'etatproposition' => 'V'],
            ['periode' => 'ASC', 'id' => 'ASC']
        );

        /** @var Proposition $proposition */
        foreach ($propositions as $proposition) {
            $offre = $proposition->getOffre();
            if ($offre === null) {
                continue;
            }

            $necessaire = 0;
            /** @var NecessiterRole $n */
            foreach ($offre->getNecessiteRoles() as $n) {
                $necessaire += (int) $n->getNb();
            }
            $fait = 0;
            $prevu = 0;
            /** @var UtiliserRole $u */
            foreach ($proposition->getUtiliseRoles() as $u) {
                $fait += (int) $u->getNbfait();
                $prevu += (int) $u->getNbjourtravailprevu();
            }

            $moisFin = (int) $proposition->getPeriode() + (int) $offre->getDeadline() - 1;
            $livre = $game->getPeriode() > $moisFin || ($game->getPeriode() === $moisFin && $game->getPhase() === '3');

            $resultat[] = [
                'client' => (string) $offre->getTitre(),
                'avancement' => $necessaire > 0 ? min(1, $fait / $necessaire) : 1,
                'livre' => $livre,
                'enRetard' => !$livre && $game->getPeriode() === $moisFin && $fait + $prevu < $necessaire,
                'moisFin' => $moisFin,
            ];
        }

        return $resultat;
    }

    private function medailles(Equipe $equipe): array
    {
        $resultat = [];
        /** @var MedailleEquipe $m */
        foreach ($equipe->getMedailles() as $m) {
            $resultat[] = [
                'cle' => (string) $m->getMedaille()->getCle(),
                'nom' => (string) $m->getMedaille()->getNom(),
                'periode' => (int) $m->getPeriode(),
            ];
        }

        return $resultat;
    }

    private function serie(?string $json): array
    {
        // Les séries sont parfois encodées deux fois (setter de l'entité + appelant)
        $valeurs = json_decode((string) $json, true);
        if (is_string($valeurs)) {
            $valeurs = json_decode($valeurs, true);
        }

        return is_array($valeurs) ? array_map('floatval', array_values($valeurs)) : [];
    }
}
