<?php

namespace App\Controller;

use App\Entity\Equipe;
use App\Entity\Penalite;
use App\Repository\EquipeRepository;
use App\Repository\GameRepository;
use App\Repository\PenaliteRepository;
use App\Service\AnalyseSaisies;
use App\Service\ExplicationPenalites;
use Symfony\Component\HttpFoundation\RequestStack;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Annotation\Route;
use Sensio\Bundle\FrameworkExtraBundle\Configuration\IsGranted;

/**
 * Suivi de la partie par le maître : graphiques des équipes (à projeter) et journal des pénalités.
 */
#[Route(path: '/maitre')]
#[IsGranted('ROLE_MAITRE')]
class MaitreSuiviController extends AbstractMaitreController
{
    public function __construct(EquipeRepository $equipesRepository, GameRepository $gamesRepository, RequestStack $session)
    {
        parent::__construct($equipesRepository, $gamesRepository, $session->getSession());
    }

    /**
     * Étape 2B : bilan des saisies en cours de chaque équipe, à la demande du maître (bouton).
     * Rien n'est montré aux joueurs : ils doivent pouvoir se tromper.
     */
    #[Route(path: '/analyse-saisies', name: 'maitre_analyse_saisies', options: ['expose' => true])]
    public function analyseSaisies(AnalyseSaisies $analyse): Response
    {
        if ($this->gameActif->getPhase() !== '2b') {
            return new Response('<p class="text-muted mb-0">L\'analyse des saisies est disponible pendant l\'étape 2B.</p>');
        }

        $resultats = $analyse->analyser($this->gameActif, $this->equipes);

        return $this->render('maitre/analyse-saisies.html.twig', [
            'gameActif' => $this->gameActif,
            'resultats' => $resultats,
            'heure' => new \DateTimeImmutable(),
            'nbPenalites' => count(array_filter($resultats, fn ($r) => $r['niveau'] === AnalyseSaisies::PENALITE)),
            'coutTotal' => array_sum(array_column($resultats, 'coutEstime')),
        ]);
    }

    #[Route(path: '/graphiques', name: 'maitre_graphiques')]
    public function graphiques(): Response
    {
        $series = [];
        foreach ($this->equipes as $equipe) {
            $series[] = [
                'nom' => $equipe->getNom(),
                'couleur' => $equipe->getCouleur() ?: '#868e96',
                'ca' => self::serie($equipe->getGraphCa()),
                'projets' => self::serie($equipe->getGraphNbprojets()),
                'salaries' => self::serie($equipe->getGraphNbsalaries()),
                'resultat' => self::serie($equipe->getGraphResultat()),
            ];
        }

        return $this->render('maitre/graphiques.html.twig', [
            'gameActif' => $this->gameActif,
            'series' => $series,
        ]);
    }

    #[Route(path: '/penalites', name: 'maitre_penalites')]
    public function penalites(PenaliteRepository $penaliteRepository, ExplicationPenalites $explications): Response
    {
        $periodeMax = max(1, (int) $this->gameActif->getPeriode());

        // Tableau récapitulatif équipe × mois, et détail par équipe puis par mois
        $parEquipe = [];
        foreach ($this->equipes as $equipe) {
            $parEquipe[$equipe->getId()] = [
                'equipe' => $equipe,
                'total' => 0.0,
                'nombre' => 0,
                'mois' => [],
                'types' => [],
            ];
        }
        $totauxTypes = [];
        foreach ($penaliteRepository->pourPartie($this->gameActif) as $p) {
            $id = $p->getEquipe()->getId();
            if (!isset($parEquipe[$id])) {
                continue;
            }
            $ligne = &$parEquipe[$id];
            $ligne['total'] += $p->getTotal();
            $ligne['nombre']++;
            $ligne['types'][$p->getType()] = ($ligne['types'][$p->getType()] ?? 0) + 1;
            $ligne['mois'][$p->getPeriode()]['total'] = ($ligne['mois'][$p->getPeriode()]['total'] ?? 0) + $p->getTotal();
            $ligne['mois'][$p->getPeriode()]['penalites'][] = ['penalite' => $p, 'texte' => $explications->expliquer($p)];
            $ligne['mois'][$p->getPeriode()]['types'][$p->getType()] = true;
            $totauxTypes[$p->getType()] = ($totauxTypes[$p->getType()] ?? 0) + 1;
            unset($ligne);
        }

        $maxCellule = 1.0;
        foreach ($parEquipe as $ligne) {
            foreach ($ligne['mois'] as $m) {
                $maxCellule = max($maxCellule, $m['total']);
            }
        }

        return $this->render('maitre/penalites.html.twig', [
            'gameActif' => $this->gameActif,
            'periodeMax' => $periodeMax,
            'parEquipe' => $parEquipe,
            'maxCellule' => $maxCellule,
            'types' => ExplicationPenalites::TYPES,
            'totauxTypes' => $totauxTypes,
            'fiches' => $this->fichesTypes(),
        ]);
    }

    /** Fiches de référence des types de pénalités (à projeter pour expliquer les règles) */
    private function fichesTypes(): array
    {
        return [
            Penalite::PLANNING => [
                'quand' => 'Pour un rôle, les jours affectés aux projets dépassent les jours disponibles (salariés × jours du mois + freelances embauchés − tâches récurrentes).',
                'consequence' => 'Les jours en trop sont faits par des freelances au tarif freelance, plus une pénalité forfaitaire.',
            ],
            Penalite::PROJET => [
                'quand' => 'Un projet arrive à son mois d\'échéance sans que tous les jours nécessaires aient été réalisés.',
                'consequence' => 'L\'application termine le projet avec des freelances au tarif freelance, plus une pénalité forfaitaire.',
            ],
            Penalite::MATERIEL => [
                'quand' => 'L\'équipe a plus de salariés que d\'ordinateurs.',
                'consequence' => 'Les machines manquantes sont louées d\'office, plus une pénalité forfaitaire.',
            ],
            Penalite::SURFACE => [
                'quand' => 'L\'équipe a plus de salariés que la capacité de ses locaux (elle a recruté sans déménager vers plus grand).',
                'consequence' => 'Pénalité forfaitaire chaque mois tant que la situation dure.',
            ],
            // Pas de fiche « aucuns locaux » : chaque équipe reçoit un local au début de la partie et ne peut
            // ensuite que changer pour un autre, ce cas ne peut pas se produire en jeu.
        ];
    }

    /** Séries graphiques enregistrées en JSON (parfois encodé deux fois) */
    private static function serie(mixed $json): array
    {
        $valeurs = is_array($json) ? $json : json_decode((string) $json, true);
        if (is_string($valeurs)) {
            $valeurs = json_decode($valeurs, true);
        }

        return is_array($valeurs) ? array_map('floatval', array_values($valeurs)) : [];
    }
}
