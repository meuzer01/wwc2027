<?php

namespace App\Service;

use App\Entity\Equipe;
use App\Entity\EquipeRole;
use App\Entity\Game;
use App\Entity\Proposition;
use App\Entity\Role;
use App\Entity\UtiliserRole;
use App\Repository\NecessiterRoleRepository;
use App\Repository\PropositionRepository;
use App\Repository\RecurrenteRoleRepository;
use App\Repository\RoleRepository;

/**
 * Étape 2B, côté maître uniquement : analyse des saisies en cours de chaque équipe.
 *
 * Rejoue « à blanc » les contrôles du calcul de fin de mois (MyEquipe::calcul22) sur les saisies
 * actuelles, sans rien enregistrer, pour annoncer au maître les pénalités qui tomberont si l'équipe
 * ne corrige rien. Ajoute aussi des points d'attention qui ne coûtent pas de pénalité mais
 * trahissent une erreur de raisonnement (effectifs payés à ne rien faire, projet qui prend du retard...).
 *
 * Volontairement, rien de tout cela n'est montré aux joueurs : se tromper fait partie de l'apprentissage.
 */
class AnalyseSaisies
{
    public const PENALITE = 'penalite';   // pénalité certaine si rien ne change
    public const ATTENTION = 'attention'; // risque ou saisie peu logique
    public const INFO = 'info';           // gaspillage ou remarque

    public function __construct(
        private RoleRepository $roleRepository,
        private PropositionRepository $propositionRepository,
        private NecessiterRoleRepository $necessiterRoleRepository,
        private RecurrenteRoleRepository $recurrenteRoleRepository,
    ) {
    }

    /**
     * @param Equipe[] $equipes
     * @return array<int, array{equipe: Equipe, constats: array, coutEstime: float, niveau: string, roles: array, projets: array, effectif: array}>
     */
    public function analyser(Game $game, array $equipes): array
    {
        $periode = (int) $game->getPeriode();
        $joursMois = (int) $game->getNbJourMois();
        $roles = $this->roleRepository->findBy(['game' => $game->getId()]);

        // Charge des tâches récurrentes par rôle (somme de toutes les tâches, comme le calcul de fin de mois)
        $recurrentes = [];
        foreach ($this->recurrenteRoleRepository->findGame($game->getId()) as $rr) {
            $id = $rr->getRole()->getId();
            $recurrentes[$id] = ($recurrentes[$id] ?? 0) + (int) $rr->getNbjour();
        }

        // Besoins de chaque offre, par rôle
        $besoins = [];
        foreach ($this->necessiterRoleRepository->findGame($game->getId()) as $n) {
            $besoins[$n->getOffre()->getId()][$n->getRole()->getId()] = (int) $n->getNb();
        }

        $resultats = [];
        foreach ($equipes as $equipe) {
            $resultats[] = $this->analyserEquipe($game, $equipe, $roles, $recurrentes, $besoins, $periode, $joursMois);
        }

        return $resultats;
    }

    /**
     * @param Role[] $roles
     */
    private function analyserEquipe(Game $game, Equipe $equipe, array $roles, array $recurrentes, array $besoins, int $periode, int $joursMois): array
    {
        $constats = [];
        $cout = 0.0;
        $forfaitFreelance = false;

        /** @var array<int, EquipeRole> $effectifs */
        $effectifs = [];
        foreach ($equipe->getRoles() as $er) {
            $effectifs[$er->getRole()->getId()] = $er;
        }

        // Projets attribués à l'équipe (mêmes critères que le calcul de fin de mois)
        /** @var Proposition[] $propositions */
        $propositions = $this->propositionRepository->findBy(['equipe' => $equipe->getId(), 'etatproposition' => 'V', 'decline' => 1]);

        // ---- Jours planifiés, par rôle et par projet ---------------------------------------
        $planifie = [];
        $projets = [];
        foreach ($propositions as $p) {
            $offre = $p->getOffre();
            $echeance = (int) $p->getPeriode() + (int) $offre?->getDeadline() - 1;
            $enCours = $echeance >= $periode;
            $lignes = [];
            /** @var UtiliserRole $ur */
            foreach ($p->getUtiliseRoles() as $ur) {
                $rid = $ur->getRole()->getId();
                $prevu = (int) $ur->getNbjourtravailprevu();
                $planifie[$rid] = ($planifie[$rid] ?? 0) + $prevu;
                $lignes[$rid] = [
                    'prevu' => $prevu,
                    'fait' => (int) $ur->getNbfait(),
                    'besoin' => $besoins[$offre?->getId()][$rid] ?? 0,
                ];
            }
            if ($enCours) {
                $projets[] = [
                    'titre' => $offre?->getTitre(),
                    'echeance' => $echeance,
                    'moisRestants' => $echeance - $periode, // mois encore disponibles après celui-ci
                    'roles' => $lignes,
                ];
            }
        }

        // ---- Capacité par rôle : la même formule que le calcul de fin de mois ---------------
        $parRole = [];
        $totalCDD = 0;
        $nouveauxCDD = 0;
        foreach ($roles as $role) {
            $rid = $role->getId();
            $er = $effectifs[$rid] ?? null;
            $cdd = $er ? (int) $er->getNbCDD() + (int) $er->getNbEmbaucheCDD() : 0;
            $freelance = $er ? (int) $er->getNbEmbaucheFreelance() : 0;
            $recurrent = $recurrentes[$rid] ?? 0;
            $dispo = $cdd * $joursMois + $freelance - $recurrent;
            $prevu = $planifie[$rid] ?? 0;
            $totalCDD += $cdd;
            $nouveauxCDD += $er ? (int) $er->getNbEmbaucheCDD() : 0;

            $parRole[$rid] = [
                'libelle' => $role->getLibelle(),
                'cdd' => $cdd,
                'embauches' => $er ? (int) $er->getNbEmbaucheCDD() : 0,
                'freelance' => $freelance,
                'recurrent' => $recurrent,
                'dispo' => $dispo,
                'prevu' => $prevu,
                'solde' => $dispo - $prevu,
            ];

            if ($prevu > $dispo) {
                $enTrop = $prevu - $dispo;
                $montant = $enTrop * (float) $role->getSalaireFreelance();
                $cout += $montant;
                $forfaitFreelance = true;
                $constats[] = [
                    'niveau' => self::PENALITE,
                    'theme' => 'Planning',
                    'titre' => sprintf('%s : %d jour(s) planifié(s) de trop', $role->getLibelle(), $enTrop),
                    'detail' => sprintf(
                        '%d jours affectés aux projets, mais seulement %d disponibles (%d salarié(s) × %d j + %d j de freelance − %d j de tâches récurrentes). Les jours manquants seront facturés en freelance d\'office (%s €/j).',
                        $prevu, $dispo, $cdd, $joursMois, $freelance, $recurrent, self::euros((float) $role->getSalaireFreelance())
                    ),
                    'cout' => $montant,
                ];
            } elseif ($freelance > 0 && $dispo - $prevu >= $freelance) {
                // Les freelances réservés ne servent à rien : les salariés suffisent déjà
                $constats[] = [
                    'niveau' => self::INFO,
                    'theme' => 'Freelances',
                    'titre' => sprintf('%s : %d jour(s) de freelance inutiles', $role->getLibelle(), $freelance),
                    'detail' => sprintf('Les salariés couvrent déjà les %d jours planifiés : les %d jours de freelance seront payés sans être utilisés (%s €).',
                        $prevu, $freelance, self::euros($freelance * (float) $role->getSalaireFreelance())),
                    'cout' => 0,
                ];
            } elseif ($cdd > 0 && $dispo - $prevu >= $joursMois) {
                // Au moins un salarié entier sans travail ce mois-ci
                $constats[] = [
                    'niveau' => self::INFO,
                    'theme' => 'Sous-emploi',
                    'titre' => sprintf('%s : %d jour(s) payés non affectés', $role->getLibelle(), $dispo - $prevu),
                    'detail' => sprintf('%d jours disponibles, %d planifiés : l\'équivalent de %s salarié(s) payé(s) à ne rien faire ce mois-ci.',
                        $dispo, $prevu, self::nombre(($dispo - $prevu) / max(1, $joursMois))),
                    'cout' => 0,
                ];
            }
        }

        // ---- Projets : fin de projet ce mois-ci, retard, jours en trop ----------------------
        foreach ($projets as $projet) {
            $manques = [];
            $surplus = [];
            $rienPrevu = [];
            $intenables = [];
            foreach ($projet['roles'] as $rid => $l) {
                $libelle = $parRole[$rid]['libelle'] ?? '?';
                $reste = $l['besoin'] - $l['fait'] - $l['prevu'];
                if ($reste > 0 && $projet['moisRestants'] === 0) {
                    $manques[] = ['role' => $libelle, 'jours' => $reste, 'rid' => $rid];
                } elseif ($reste < 0) {
                    $surplus[] = sprintf('%s +%d j', $libelle, -$reste);
                } elseif ($reste > 0 && $l['prevu'] === 0) {
                    $rienPrevu[] = sprintf('%s (%d j restants)', $libelle, $reste);
                }
                // Projet à rendre plus tard : ce qui restera après ce mois tient-il dans les mois restants,
                // avec la capacité mensuelle actuelle du rôle (sans compter les autres projets) ?
                $capaciteMensuelle = max(0, $parRole[$rid]['dispo'] ?? 0);
                if ($reste > 0 && $projet['moisRestants'] > 0 && $reste > $projet['moisRestants'] * $capaciteMensuelle) {
                    $intenables[] = sprintf('%s : %d j restants pour %d j/mois disponibles', $libelle, $reste, $capaciteMensuelle);
                }
            }

            if ($manques !== []) {
                $montant = 0.0;
                $morceaux = [];
                foreach ($manques as $m) {
                    $tarif = 0.0;
                    foreach ($roles as $role) {
                        if ($role->getId() === $m['rid']) {
                            $tarif = (float) $role->getSalaireFreelance();
                        }
                    }
                    $montant += $m['jours'] * $tarif;
                    $morceaux[] = sprintf('%s : %d j', $m['role'], $m['jours']);
                }
                $cout += $montant;
                $forfaitFreelance = true;
                $constats[] = [
                    'niveau' => self::PENALITE,
                    'theme' => 'Projet à rendre',
                    'titre' => sprintf('« %s » ne sera pas fini ce mois-ci', $projet['titre']),
                    'detail' => sprintf('Dernier mois du projet et il manque encore %s. Le reste sera terminé d\'office en freelance.', implode(', ', $morceaux)),
                    'cout' => $montant,
                ];
            } elseif ($intenables !== []) {
                $constats[] = [
                    'niveau' => self::ATTENTION,
                    'theme' => 'Projet en cours',
                    'titre' => sprintf('« %s » : impossible à finir à temps avec les effectifs actuels', $projet['titre']),
                    'detail' => sprintf('Échéance dans %d mois. %s. Sans embauche ni freelance, la fin du projet sera facturée en pénalité.',
                        $projet['moisRestants'], implode(' ; ', $intenables)),
                    'cout' => 0,
                ];
            } elseif ($rienPrevu !== [] && $projet['moisRestants'] > 0) {
                $constats[] = [
                    'niveau' => self::ATTENTION,
                    'theme' => 'Projet en cours',
                    'titre' => sprintf('« %s » : rien de prévu ce mois-ci pour %s', $projet['titre'], count($rienPrevu) > 1 ? 'plusieurs rôles' : 'un rôle'),
                    'detail' => sprintf('%s. Échéance dans %d mois : le retard devra être rattrapé plus tard.', implode(', ', $rienPrevu), $projet['moisRestants']),
                    'cout' => 0,
                ];
            }

            if ($surplus !== []) {
                $constats[] = [
                    'niveau' => self::INFO,
                    'theme' => 'Projet en cours',
                    'titre' => sprintf('« %s » : plus de jours que nécessaire', $projet['titre']),
                    'detail' => sprintf('Jours planifiés au-delà du besoin du projet : %s. Ces jours sont consommés pour rien.', implode(', ', $surplus)),
                    'cout' => 0,
                ];
            }
        }

        if ($forfaitFreelance && (float) $game->getPenaliteFreelance() > 0) {
            $cout += (float) $game->getPenaliteFreelance();
        }

        // ---- Matériel -----------------------------------------------------------------------
        $machines = (int) $equipe->getMateriel() + (int) $equipe->getMaterielLoue() + (int) $equipe->getAchatMateriel();
        if ($machines < $totalCDD) {
            $manque = $totalCDD - $machines;
            $montant = $manque * (float) $game->getLocationMateriel() + (float) $game->getPenaliteMachine();
            $cout += $montant;
            $constats[] = [
                'niveau' => self::PENALITE,
                'theme' => 'Matériel',
                'titre' => sprintf('%d poste(s) de travail manquant(s)', $manque),
                'detail' => sprintf('%d salarié(s)%s pour %d machine(s) (%d possédée(s), %d louée(s), %d demandée(s) ce mois-ci).',
                    $totalCDD, $nouveauxCDD > 0 ? sprintf(' dont %d embauche(s)', $nouveauxCDD) : '',
                    $machines, (int) $equipe->getMateriel(), (int) $equipe->getMaterielLoue(), (int) $equipe->getAchatMateriel()),
                'cout' => $montant,
            ];
        } elseif ($machines > $totalCDD && (int) $equipe->getAchatMateriel() > 0) {
            $constats[] = [
                'niveau' => self::INFO,
                'theme' => 'Matériel',
                'titre' => sprintf('%d machine(s) de plus que de salariés', $machines - $totalCDD),
                'detail' => sprintf('%d machine(s) pour %d salarié(s) : la location en trop sera payée sans servir.', $machines, $totalCDD),
                'cout' => 0,
            ];
        }

        // ---- Locaux ---------------------------------------------------------------------------
        $surface = $equipe->getSurface();
        if ($surface !== null) {
            $capacite = (int) $surface->getCapaciteMaximal();
            if ($totalCDD > $capacite) {
                $cout += (float) $game->getPenaliteSurface();
                $constats[] = [
                    'niveau' => self::PENALITE,
                    'theme' => 'Locaux',
                    'titre' => sprintf('Locaux trop petits : %d salarié(s) pour %d place(s)', $totalCDD, $capacite),
                    'detail' => sprintf('« %s » ne suffit plus%s. Il faut choisir des locaux plus grands avant la fin de l\'étape.',
                        $surface->getDisplay(), $nouveauxCDD > 0 ? sprintf(' avec les %d embauche(s) prévue(s)', $nouveauxCDD) : ''),
                    'cout' => (float) $game->getPenaliteSurface(),
                ];
            } elseif ($totalCDD === $capacite && $nouveauxCDD > 0) {
                $constats[] = [
                    'niveau' => self::ATTENTION,
                    'theme' => 'Locaux',
                    'titre' => 'Locaux pleins après les embauches',
                    'detail' => sprintf('%d salarié(s) pour %d place(s) : la prochaine embauche obligera à déménager.', $totalCDD, $capacite),
                    'cout' => 0,
                ];
            }
        }

        // ---- Synthèse --------------------------------------------------------------------------
        $ordre = [self::PENALITE => 0, self::ATTENTION => 1, self::INFO => 2];
        usort($constats, fn ($a, $b) => $ordre[$a['niveau']] <=> $ordre[$b['niveau']]);
        $niveaux = array_column($constats, 'niveau');
        $niveau = in_array(self::PENALITE, $niveaux, true) ? self::PENALITE
            : (in_array(self::ATTENTION, $niveaux, true) ? self::ATTENTION
            : ($niveaux !== [] ? self::INFO : 'ok'));

        return [
            'equipe' => $equipe,
            'constats' => $constats,
            'coutEstime' => $cout,
            'niveau' => $niveau,
            'roles' => $parRole,
            'projets' => $projets,
            'effectif' => [
                'salaries' => $totalCDD,
                'embauches' => $nouveauxCDD,
                'machines' => $machines,
                'capacite' => $surface ? (int) $surface->getCapaciteMaximal() : null,
                'locaux' => $surface?->getDisplay(),
            ],
        ];
    }

    private static function euros(float $montant): string
    {
        return number_format($montant, 0, ',', ' ');
    }

    private static function nombre(float $n): string
    {
        return rtrim(rtrim(number_format($n, 1, ',', ''), '0'), ',');
    }
}
