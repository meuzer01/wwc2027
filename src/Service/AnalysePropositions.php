<?php

namespace App\Service;

use App\Entity\Game;
use App\Entity\NecessiterRole;
use App\Entity\Offre;
use App\Entity\Proposition;
use App\Entity\Role;
use App\Entity\UtiliserRole;

/**
 * Aide à la décision du maître (étape 2A) : pour chaque offre, classe les propositions des
 * équipes et signale les prix anormaux.
 *
 *  - Classement : la moins-disante (prix le plus bas) puis la deuxième.
 *  - Fourchette : la proposition est-elle dans la fourchette de prix de l'offre ?
 *  - Coût de production : ce que coûte réellement le projet à l'équipe si elle le réalise
 *    avec ses salariés (salaire chargé, même formule que le calcul de fin de mois),
 *    ou entièrement en freelances. Un prix sous le coût salarié = vente à perte.
 */
class AnalysePropositions
{
    /** Au-delà de prix max × 1,25 : proposition « très au-dessus » de la valeur du projet */
    public const SEUIL_TRES_AU_DESSUS = 1.25;

    /**
     * @param Offre[]                  $offres
     * @param Proposition[]            $propositions propositions du mois (toutes équipes)
     * @param Role[]                   $roles
     * @param NecessiterRole[]         $necessites   jours nécessaires par offre et par rôle
     *
     * @return array<int, array> analyse indexée par id d'offre
     */
    public function analyser(Game $game, array $offres, array $propositions, array $roles, array $necessites): array
    {
        // Coût d'une journée par rôle : salarié (salaire mensuel chargé / jours par mois) et freelance
        $coutJourSalarie = [];
        $coutJourFreelance = [];
        foreach ($roles as $role) {
            $coutJourSalarie[$role->getId()] = $role->getSalaireCDD() * (1 + $game->getCoeffChargePat()) / max(1, $game->getNbJourMois());
            $coutJourFreelance[$role->getId()] = $role->getSalaireFreelance();
        }

        $joursNecessaires = [];
        foreach ($necessites as $n) {
            $joursNecessaires[$n->getOffre()->getId()][$n->getRole()->getId()] = $n->getNb();
        }

        $analyse = [];
        foreach ($offres as $offre) {
            $jours = $joursNecessaires[$offre->getId()] ?? [];
            $coutSalarie = 0;
            $coutFreelance = 0;
            foreach ($jours as $roleId => $nb) {
                $coutSalarie += $nb * ($coutJourSalarie[$roleId] ?? 0);
                $coutFreelance += $nb * ($coutJourFreelance[$roleId] ?? 0);
            }
            $analyse[$offre->getId()] = [
                'offre' => $offre,
                'joursNecessaires' => $jours,
                'totalJours' => array_sum($jours),
                'coutSalarie' => round($coutSalarie),
                'coutFreelance' => round($coutFreelance),
                'reponses' => [],
                'declinees' => [],
            ];
        }

        foreach ($propositions as $proposition) {
            $offreId = $proposition->getOffre()?->getId();
            if (!isset($analyse[$offreId])) {
                continue;
            }
            // Attention : dans ce modèle, decline = 1 signifie que l'équipe A RÉPONDU à l'offre
            if (!$proposition->getDecline()) {
                $analyse[$offreId]['declinees'][] = $proposition->getEquipe();
                continue;
            }
            $analyse[$offreId]['reponses'][] = $this->analyserProposition($proposition, $analyse[$offreId]);
        }

        // Tri par prix croissant et rang (les ex aequo partagent le même rang ; prix non saisi exclu)
        foreach ($analyse as &$a) {
            usort($a['reponses'], function ($x, $y) {
                if ($x['prixSaisi'] !== $y['prixSaisi']) {
                    return $x['prixSaisi'] ? -1 : 1;
                }

                return $x['prix'] <=> $y['prix'] ?: strcmp((string) $x['equipe']->getNom(), (string) $y['equipe']->getNom());
            });
            $prixDistincts = array_values(array_unique(array_map(
                fn ($r) => $r['prix'],
                array_filter($a['reponses'], fn ($r) => $r['prixSaisi'])
            )));
            foreach ($a['reponses'] as &$r) {
                $r['rang'] = $r['prixSaisi'] ? array_search($r['prix'], $prixDistincts, true) + 1 : null;
            }
            unset($r);
        }
        unset($a);

        return $analyse;
    }

    private function analyserProposition(Proposition $proposition, array $offre): array
    {
        $prix = (float) $proposition->getPrix();
        $min = (float) $offre['offre']->getPrixmin();
        $max = (float) $offre['offre']->getPrixmax();
        $prixSaisi = $prix > 0;

        // Position par rapport à la fourchette de prix
        if (!$prixSaisi) {
            $fourchette = 'non_saisi';
        } elseif ($max > 0 && $prix > $max * self::SEUIL_TRES_AU_DESSUS) {
            $fourchette = 'tres_au_dessus';
        } elseif ($max > 0 && $prix > $max) {
            $fourchette = 'au_dessus';
        } elseif ($prix < $min) {
            $fourchette = 'en_dessous';
        } else {
            $fourchette = 'dans';
        }

        // Jours estimés par l'équipe, comparés aux jours réellement nécessaires
        $joursEstimes = 0;
        /** @var UtiliserRole $u */
        foreach ($proposition->getUtiliseRoles() as $u) {
            $joursEstimes += $u->getNbestime();
        }

        $typeChoisi = $proposition->getTypeprojet();
        $typeAttendu = $offre['offre']->getTypeprojet();

        return [
            'proposition' => $proposition,
            'equipe' => $proposition->getEquipe(),
            'prix' => $prix,
            'prixSaisi' => $prixSaisi,
            'fourchette' => $fourchette,
            // Vente à perte : le prix ne couvre même pas le coût des salariés de l'équipe
            'aPerte' => $prixSaisi && $prix < $offre['coutSalarie'],
            // Marge par rapport au coût salarié
            'marge' => $prixSaisi ? round($prix - $offre['coutSalarie']) : null,
            'joursEstimes' => $joursEstimes,
            'typeChoisi' => $typeChoisi,
            'typeErrone' => $typeChoisi !== null && $typeAttendu !== null && $typeChoisi->getId() !== $typeAttendu->getId(),
        ];
    }
}
