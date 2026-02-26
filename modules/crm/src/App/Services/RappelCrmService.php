<?php

namespace Asnec\Crm\App\Services;

use App\Services\NotificationService;
use Asnec\Crm\App\Models\ActiviteCrm;
use Asnec\Crm\App\Models\SuiviRelanceTiers;
use Asnec\SettingsErp\App\Models\EmailConfiguration;
use Carbon\Carbon;
use Illuminate\Support\Facades\Log;

class RappelCrmService
{
    private const TAG_CONFIG  = 'RAPPEL_EMAIL_EVENTS';
    private const FALLBACK_JOURS = 1;

    // ─── Point d'entrée principal ─────────────────────────────────────────────

    /**
     * Traite tous les rappels du jour (J et J-jour_rappel pour activités + relances).
     * Retourne le nombre de rappels envoyés par catégorie.
     */
    public function traiterTousLesRappels(): array
    {
        $jourRappel = $this->getJourRappel();

        return [
            'activites_j'      => $this->envoyerRappelsActivites('J'),
            'activites_j_m1'   => $this->envoyerRappelsActivites('J_AVANT', $jourRappel),
            'relances_j'       => $this->envoyerRappelsRelances('J'),
            'relances_j_m1'    => $this->envoyerRappelsRelances('J_AVANT', $jourRappel),
        ];
    }

    // ─── Activités CRM ───────────────────────────────────────────────────────

    /**
     * Envoie les rappels pour les activités avec statut PLANIFIE
     * dues aujourd'hui (J) ou dans $jours jours (J_AVANT).
     */
    public function envoyerRappelsActivites(string $delai, int $jours = 1): int
    {
        [$flagField, $date, $isAvant] = $this->resolveDelai($delai, $jours);

        $activites = ActiviteCrm::where('statut', 'PLANIFIE')
            ->where($flagField, false)
            ->whereDate('date_echeance', $date)
            ->with(['createdBy', 'lead:id', 'opportunite:id', 'tiers:id'])
            ->get();

        $count = 0;

        foreach ($activites as $activite) {
            try {
                $userIds = $this->getActiviteUserIds($activite);

                if (empty($userIds)) {
                    $activite->update([$flagField => true]);
                    continue;
                }

                $dateFormatee = $activite->date_echeance->format('d/m/Y');
                $titre        = $isAvant
                    ? "Rappel J-{$jours} : {$activite->titre}"
                    : "Rappel du jour : {$activite->titre}";
                $message      = $isAvant
                    ? "L'activité \"{$activite->titre}\" est prévue dans {$jours} jour(s) le {$dateFormatee}."
                    : "L'activité \"{$activite->titre}\" est prévue aujourd'hui {$dateFormatee}.";

                NotificationService::envoyer(
                    userIds: $userIds,
                    module:  'crm',
                    type:    $isAvant ? 'rappel_activite_j_moins_1' : 'rappel_activite_j',
                    titre:   $titre,
                    message: $message,
                    options: [
                        'action_url'      => $this->buildActiviteUrl($activite),
                        'icon'            => 'i-heroicons-calendar-days',
                        'icon_color'      => $isAvant ? 'orange' : 'red',
                        'reference_id'    => $activite->id,
                        'reference_type'  => ActiviteCrm::class,
                        'reference_label' => $activite->titre,
                        'envoyer_email'   => true,
                        'envoyer_sms'     => true,
                        'sujet_email'     => $titre,
                    ],
                );

                $activite->update([$flagField => true]);
                $count++;

            } catch (\Throwable $e) {
                Log::error("[RappelCrmService] Erreur activité #{$activite->id} : {$e->getMessage()}");
            }
        }

        return $count;
    }

    // ─── Relances ─────────────────────────────────────────────────────────────

    /**
     * Envoie les rappels pour les relances avec statut PLANIFIE
     * prévues aujourd'hui (J) ou dans $jours jours (J_AVANT).
     */
    public function envoyerRappelsRelances(string $delai, int $jours = 1): int
    {
        [$flagField, $date, $isAvant] = $this->resolveDelai($delai, $jours);

        $relances = SuiviRelanceTiers::where('statut', 'PLANIFIE')
            ->where($flagField, false)
            ->whereDate('date_prevue', $date)
            ->with(['createdBy', 'objetRelance:id,name', 'lead:id', 'opportunite:id', 'tiers:id'])
            ->get();

        $count = 0;

        foreach ($relances as $relance) {
            try {
                $userId = $relance->created_by;

                if (!$userId) {
                    $relance->update([$flagField => true]);
                    continue;
                }

                $label        = $relance->objetRelance?->name ?? 'Relance';
                $dateFormatee = $relance->date_prevue->format('d/m/Y');
                $titre        = $isAvant
                    ? "Rappel J-{$jours} : {$label}"
                    : "Rappel du jour : {$label}";
                $message      = $isAvant
                    ? "La relance \"{$label}\" est prévue dans {$jours} jour(s) le {$dateFormatee}."
                    : "La relance \"{$label}\" est prévue aujourd'hui {$dateFormatee}.";

                NotificationService::envoyer(
                    userIds: [$userId],
                    module:  'crm',
                    type:    $isAvant ? 'rappel_relance_j_moins_1' : 'rappel_relance_j',
                    titre:   $titre,
                    message: $message,
                    options: [
                        'action_url'      => $this->buildRelanceUrl($relance),
                        'icon'            => 'i-heroicons-phone-arrow-up-right',
                        'icon_color'      => $isAvant ? 'orange' : 'red',
                        'reference_id'    => $relance->id,
                        'reference_type'  => SuiviRelanceTiers::class,
                        'reference_label' => $label,
                        'envoyer_email'   => true,
                        'envoyer_sms'     => true,
                        'sujet_email'     => $titre,
                    ],
                );

                $relance->update([$flagField => true]);
                $count++;

            } catch (\Throwable $e) {
                Log::error("[RappelCrmService] Erreur relance #{$relance->id} : {$e->getMessage()}");
            }
        }

        return $count;
    }

    // ─── Helpers privés ──────────────────────────────────────────────────────

    /**
     * Lit le nombre de jours de rappel depuis email_configurations.
     * Fallback à 1 si la config est absente ou la table inaccessible.
     */
    public function getJourRappel(): int
    {
        try {
            $config = EmailConfiguration::getByTag(self::TAG_CONFIG);
            return $config?->jour_rappel ?? self::FALLBACK_JOURS;
        } catch (\Throwable) {
            return self::FALLBACK_JOURS;
        }
    }

    /**
     * Résout les paramètres selon le délai fourni.
     * Retourne [flagField, date, isAvant]
     */
    private function resolveDelai(string $delai, int $jours = 1): array
    {
        $isAvant = ($delai === 'J_AVANT');

        return [
            $isAvant ? 'rappel_j_moins_1_envoye' : 'rappel_j_envoye',
            $isAvant ? Carbon::today()->addDays($jours)->startOfDay() : Carbon::today()->startOfDay(),
            $isAvant,
        ];
    }

    /**
     * Collecte les IDs utilisateurs à notifier pour une activité.
     * → created_by + tous les participants (dédoublonnés, sans null).
     */
    private function getActiviteUserIds(ActiviteCrm $activite): array
    {
        $userIds = [];

        if ($activite->created_by) {
            $userIds[] = (int) $activite->created_by;
        }

        if (!empty($activite->participants) && is_array($activite->participants)) {
            foreach ($activite->participants as $id) {
                if ($id) {
                    $userIds[] = (int) $id;
                }
            }
        }

        return array_values(array_unique($userIds));
    }

    /**
     * Construit l'URL de redirection pour une activité.
     * Priorité : lead → opportunité → tiers → page générique
     */
    private function buildActiviteUrl(ActiviteCrm $activite): string
    {
        if ($activite->lead_id) {
            return "/crm/leads/{$activite->lead_id}/show";
        }
        if ($activite->opportunite_id) {
            return "/crm/opportunites/{$activite->opportunite_id}/show";
        }
        if ($activite->tiers_id) {
            return "/crm/tiers/{$activite->tiers_id}/show";
        }

        return '/crm';
    }

    /**
     * Construit l'URL de redirection pour une relance.
     */
    private function buildRelanceUrl(SuiviRelanceTiers $relance): string
    {
        if ($relance->lead_id) {
            return "/crm/leads/{$relance->lead_id}/show";
        }
        if ($relance->opportunite_id) {
            return "/crm/opportunites/{$relance->opportunite_id}/show";
        }
        if ($relance->tiers_id) {
            return "/crm/tiers/{$relance->tiers_id}/show";
        }

        return '/crm';
    }
}
