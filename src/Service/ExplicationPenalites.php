<?php

namespace App\Service;

use App\Entity\Penalite;

/**
 * Textes pédagogiques des pénalités : ce qui s'est passé (avec les chiffres de l'équipe),
 * pourquoi l'application a dû intervenir, et comment l'éviter.
 *
 * Utilisés APRÈS le calcul de fin de mois uniquement (page du maître, bilan de l'étape 3 du joueur) :
 * aucun avertissement n'est donné aux joueurs pendant leurs saisies, l'erreur fait partie de l'apprentissage.
 */
class ExplicationPenalites
{
    private const MOIS = ['', 'janvier', 'février', 'mars', 'avril', 'mai', 'juin', 'juillet', 'août', 'septembre', 'octobre', 'novembre', 'décembre'];

    public const TYPES = [
        Penalite::PLANNING => ['icone' => '📅', 'titre' => 'Affectations au-delà des effectifs', 'couleur' => '#e8590c'],
        Penalite::PROJET => ['icone' => '⏰', 'titre' => 'Projet terminé d\'office par des freelances', 'couleur' => '#c92a2a'],
        Penalite::MATERIEL => ['icone' => '💻', 'titre' => 'Ordinateurs manquants', 'couleur' => '#5f3dc4'],
        Penalite::SURFACE => ['icone' => '🏢', 'titre' => 'Locaux trop petits', 'couleur' => '#1971c2'],
        Penalite::SANS_SURFACE => ['icone' => '🏚️', 'titre' => 'Aucuns locaux choisis', 'couleur' => '#1971c2'],
    ];

    /**
     * @return array{icone: string, titre: string, couleur: string, accroche: string, passe: string, pourquoi: string, eviter: string, calcul: string[]}
     */
    public function expliquer(Penalite $p): array
    {
        $type = self::TYPES[$p->getType()] ?? ['icone' => '⚠️', 'titre' => 'Pénalité', 'couleur' => '#868e96'];
        $role = $p->getRole() ?? '';
        $n = $p->getQuantite();

        switch ($p->getType()) {
            case Penalite::PLANNING:
                $prevu = $p->detail('prevu', 0);
                $possible = $p->detail('possible', 0);
                $accroche = sprintf('Trop de jours de %s affectés : %d jour%s de freelance appelé%s en urgence.', $role, $n, $this->s($n), $this->s($n));
                $passe = sprintf(
                    "L'équipe a affecté %d jours de travail de %s aux projets, mais n'en disposait que de %d "
                    .'(%d salarié%s en CDD × %d jours%s%s). '
                    ."Il manquait %d jour%s : l'application a fait appel à des freelances pour les assurer.",
                    $prevu, $role, $possible,
                    $p->detail('cdd', 0), $this->s($p->detail('cdd', 0)), $p->detail('joursParSalarie', 0),
                    $p->detail('freelancesPrevus', 0) > 0 ? sprintf(' + %d jours de freelance prévus', $p->detail('freelancesPrevus')) : '',
                    $p->detail('recurrentes', 0) > 0 ? sprintf(' − %d jours pris par les tâches récurrentes', $p->detail('recurrentes')) : '',
                    $n, $this->s($n)
                );
                $pourquoi = "On ne peut pas faire travailler des salariés qu'on n'a pas : chaque jour affecté doit correspondre "
                    ."à un jour réellement disponible. Un freelance appelé au dernier moment coûte plus cher qu'un salarié, "
                    .'et l\'urgence est sanctionnée par un forfait.';
                $eviter = 'Avant de valider les affectations, comparer pour chaque rôle le total des jours affectés (tous projets confondus) '
                    .'aux jours disponibles : salariés × jours du mois, + freelances embauchés, − tâches récurrentes. '
                    .'Recruter ou embaucher des freelances à l\'avance si nécessaire.';
                $calcul = [sprintf('%d jour%s × %s (tarif freelance)', $n, $this->s($n), $this->euros($p->detail('tarifFreelance', 0)))];
                break;

            case Penalite::PROJET:
                $accroche = sprintf('« %s » n\'était pas fini à temps : %d jour%s de %s rattrapé%s par des freelances.', $p->getProjet(), $n, $this->s($n), $role, $this->s($n));
                $passe = sprintf(
                    "Le projet « %s » devait être livré fin %s. Il demandait %d jours de %s, l'équipe en avait réalisé %d. "
                    ."Pour livrer le client à temps, l'application a terminé les %d jour%s manquant%s avec des freelances.",
                    $p->getProjet(), $this->mois($p->detail('echeance', $p->getPeriode())),
                    $p->detail('necessaire', 0), $role, $p->detail('fait', 0),
                    $n, $this->s($n), $this->s($n)
                );
                $pourquoi = "Un projet accepté est un engagement : il doit être livré à l'échéance. Quand l'équipe n'a pas planifié "
                    .'assez de jours, quelqu\'un d\'autre doit finir le travail, au prix fort.';
                $eviter = 'Répartir les jours nécessaires de chaque rôle sur toute la durée du projet, et vérifier le reste à faire '
                    .'le mois de l\'échéance. Ne pas accepter plus de projets que l\'équipe ne peut en réaliser.';
                $calcul = [sprintf('%d jour%s × %s (tarif freelance)', $n, $this->s($n), $this->euros($p->detail('tarifFreelance', 0)))];
                break;

            case Penalite::MATERIEL:
                $accroche = sprintf('%d salarié%s sans ordinateur : machines louées en urgence.', $n, $this->s($n));
                $passe = sprintf(
                    "L'équipe avait %d salarié%s mais seulement %d ordinateur%s. L'application a loué les %d machine%s manquante%s.",
                    $p->detail('salaries', 0), $this->s($p->detail('salaries', 0)),
                    $p->detail('materiel', 0), $this->s($p->detail('materiel', 0)),
                    $n, $this->s($n), $this->s($n)
                );
                $pourquoi = "Chaque salarié a besoin d'un poste de travail. Une location décidée dans l'urgence est sanctionnée par un forfait.";
                $eviter = 'À chaque recrutement, prévoir l\'achat ou la location du matériel correspondant le même mois.';
                $calcul = [sprintf('%d machine%s × %s (location)', $n, $this->s($n), $this->euros($p->detail('tarifLocation', 0)))];
                break;

            case Penalite::SURFACE:
                $accroche = sprintf('Bureaux trop petits : %d salarié%s de trop.', $n, $this->s($n));
                $passe = sprintf(
                    "L'équipe comptait %d salariés alors que ses locaux (%s) n'en accueillent que %d.",
                    $p->detail('salaries', 0), $p->detail('locaux', '?'), $p->detail('capacite', 0)
                );
                $pourquoi = "Les locaux doivent pouvoir accueillir tous les salariés : la surpopulation est sanctionnée.";
                $eviter = 'Quand l\'équipe grandit, vérifier la capacité des locaux et déménager à temps vers une surface plus grande.';
                $calcul = [];
                break;

            case Penalite::SANS_SURFACE:
                $accroche = 'Pas de locaux choisis : loyer de dépannage facturé.';
                $passe = "Aucuns locaux n'étaient sélectionnés pour l'équipe : l'application a facturé un loyer de dépannage, plus cher.";
                $pourquoi = 'Une entreprise doit avoir des locaux ; sans choix, la solution de secours est coûteuse.';
                $eviter = 'Choisir des locaux adaptés à l\'effectif dans les charges du mois.';
                $calcul = [sprintf('Loyer de dépannage : %s', $this->euros($p->getCoutImpose()))];
                break;

            default:
                $accroche = $passe = $pourquoi = $eviter = '';
                $calcul = [];
        }

        if ($p->getForfait() > 0) {
            $calcul[] = sprintf('Pénalité forfaitaire : %s%s', $this->euros($p->getForfait()),
                $p->detail('forfaitUniqueDuMois') ? ' (comptée une seule fois dans le mois pour tous les appels aux freelances)' : '');
        }

        return $type + [
            'accroche' => $accroche,
            'passe' => $passe,
            'pourquoi' => $pourquoi,
            'eviter' => $eviter,
            'calcul' => $calcul,
        ];
    }

    private function s(int|float $n): string
    {
        return $n > 1 ? 's' : '';
    }

    private function mois(int $periode): string
    {
        return self::MOIS[(($periode - 1) % 12) + 1] ?? (string) $periode;
    }

    private function euros(float|int $montant): string
    {
        return number_format((float) $montant, 0, ',', ' ').' €';
    }
}
