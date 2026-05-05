<?php

namespace Asnec\Crm\App\Jobs;

use App\Services\NotificationService;
use Asnec\Crm\App\Models\SuiviRelanceTiers;
use Asnec\Tenants\App\Traits\TenantAwareJob;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\Log;

/**
 * Job dispatché à la création/mise à jour d'une relance planifiée.
 * Il se déclenche exactement à l'heure de date_prevue.
 */
class RappelRelancePonctuelJob implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels, TenantAwareJob;

    public int $tries   = 3;
    public int $backoff = 30;

    public function __construct(public readonly int $relanceId)
    {
        $this->captureTenant();
    }

    public function handle(): void
    {
        $this->bootTenant();

        $relance = SuiviRelanceTiers::with([
            'objetRelance:id,name',
            'lead:id',
            'opportunite:id',
            'tiers:id',
        ])->find($this->relanceId);

        if (!$relance) {
            Log::warning("[RappelRelancePonctuelJob] Relance #{$this->relanceId} introuvable.");
            return;
        }

        // Ne pas envoyer si la relance a été annulée, réalisée ou déjà notifiée
        if ($relance->statut !== 'PLANIFIE' || $relance->rappel_ponctuel_envoye) {
            return;
        }

        $userId = $relance->created_by;
        if (!$userId) {
            $relance->update(['rappel_ponctuel_envoye' => true]);
            return;
        }

        $label        = $relance->objetRelance?->name ?? 'Relance';
        $dateFormatee = $relance->date_prevue->format('d/m/Y à H:i');
        $titre        = "Rappel : {$label}";
        $message      = "Votre relance \"{$label}\" est prévue maintenant ({$dateFormatee}).";

        try {
            NotificationService::envoyer(
                userIds: [$userId],
                module:  'crm',
                type:    'rappel_relance_ponctuel',
                titre:   $titre,
                message: $message,
                options: [
                    'action_url'      => $this->buildUrl($relance),
                    'icon'            => 'heroicons:phone-arrow-up-right',
                    'icon_color'      => 'red',
                    'reference_id'    => $relance->id,
                    'reference_type'  => SuiviRelanceTiers::class,
                    'reference_label' => $label,
                    'envoyer_email'   => true,
                    'envoyer_sms'     => true,
                    'sujet_email'     => $titre,
                ],
            );

            $relance->update(['rappel_ponctuel_envoye' => true]);

        } catch (\Throwable $e) {
            Log::error("[RappelRelancePonctuelJob] Erreur relance #{$this->relanceId} : {$e->getMessage()}");
            throw $e;
        }
    }

    public function failed(\Throwable $exception): void
    {
        Log::error('[RappelRelancePonctuelJob] Job échoué définitivement', [
            'relance_id' => $this->relanceId,
            'error'      => $exception->getMessage(),
        ]);
    }

    private function buildUrl(SuiviRelanceTiers $relance): string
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
