<?php

namespace Asnec\Crm\App\Services;

use App\Services\NotificationService;
use Asnec\Crm\App\Models\ActiviteCrm;
use Asnec\Crm\App\Models\SuiviRelanceTiers;
use Carbon\Carbon;
use Illuminate\Support\Facades\Log;

class RappelCrmService
{
    // ─── Constantes ──────────────────────────────────────────────────────────

    private const DELAI_J        = 'J';
    private const DELAI_J_MOINS_1 = 'J_MOINS_1';

    // ─── Point d'entrée principal ─────────────────────────────────────────────

    /**
     * Traite tous les rappels du jour (J et J-1 pour activités + relances).
     * Retourne le nombre total de rappels envoyés.
     */
    public function traiterTousLesRappels(): array
    {
        return [
            'activites_j'      => $this->envoyerRappelsActivites(self::DELAI_J),
            'activites_j_m1'   => $this->envoyerRappelsActivites(self::DELAI_J_MOINS_1),
            'relances_j'       => $this->envoyerRappelsRelances(self::DELAI_J),
            'relances_j_m1'    => $this->envoyerRappelsRelances(self::DELAI_J_MOINS_1),
        ];
    }

    // ─── Activités CRM ───────────────────────────────────────────────────────

    /**
     * Envoie les rappels pour les activités dues aujourd'hui (J) ou demain (J-1).
     * Retourne le nombre d'activités traitées.
     */
    public function envoyerRappelsActivites(string $delai): int
    {
        [$flagField, $date, $isJMoins1] = $this->resolveDelai($delai);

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
                $titre        = $isJMoins1
                    ? "Rappel J-1 : {$activite->titre}"
                    : "Rappel du jour : {$activite->titre}";
                $message      = $isJMoins1
                    ? "L'activité \"{$activite->titre}\" est prévue pour demain {$dateFormatee}."
                    : "L'activité \"{$activite->titre}\" est prévue aujourd'hui {$dateFormatee}.";

                NotificationService::envoyer(
                    userIds: $userIds,
                    module:  'crm',
                    type:    $isJMoins1 ? 'rappel_activite_j_moins_1' : 'rappel_activite_j',
                    titre:   $titre,
                    message: $message,
                    options: [
                        'action_url'      => $this->buildActiviteUrl($activite),
                        'icon'            => 'i-heroicons-calendar-days',
                        'icon_color'      => $isJMoins1 ? 'orange' : 'red',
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
     * Envoie les rappels pour les relances prévues aujourd'hui (J) ou demain (J-1).
     * Retourne le nombre de relances traitées.
     */
    public function envoyerRappelsRelances(string $delai): int
    {
        [$flagField, $date, $isJMoins1] = $this->resolveDelai($delai);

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
                $titre        = $isJMoins1
                    ? "Rappel J-1 : {$label}"
                    : "Rappel du jour : {$label}";
                $message      = $isJMoins1
                    ? "La relance \"{$label}\" est prévue pour demain {$dateFormatee}."
                    : "La relance \"{$label}\" est prévue aujourd'hui {$dateFormatee}.";

                NotificationService::envoyer(
                    userIds: [$userId],
                    module:  'crm',
                    type:    $isJMoins1 ? 'rappel_relance_j_moins_1' : 'rappel_relance_j',
                    titre:   $titre,
                    message: $message,
                    options: [
                        'action_url'      => $this->buildRelanceUrl($relance),
                        'icon'            => 'i-heroicons-phone-arrow-up-right',
                        'icon_color'      => $isJMoins1 ? 'orange' : 'red',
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
     * Résout les paramètres selon le délai fourni.
     * Retourne [flagField, date, isJMoins1]
     */
    private function resolveDelai(string $delai): array
    {
        $isJMoins1 = ($delai === self::DELAI_J_MOINS_1);

        return [
            $isJMoins1 ? 'rappel_j_moins_1_envoye' : 'rappel_j_envoye',
            $isJMoins1 ? Carbon::tomorrow()->startOfDay() : Carbon::today()->startOfDay(),
            $isJMoins1,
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

        // participants est casté en array dans le model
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
