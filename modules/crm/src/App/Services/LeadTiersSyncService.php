<?php

namespace Asnec\Crm\App\Services;

use Asnec\Crm\App\Models\Lead;
use Asnec\Crm\App\Models\Tiers;
use Illuminate\Support\Facades\Schema;

/**
 * Synchronisation bidirectionnelle Lead ↔ Tiers.
 *
 * Quand un Lead est modifié → les champs correspondants du Tiers lié sont mis à jour.
 * Quand un Tiers est modifié → les champs correspondants du Lead lié sont mis à jour.
 *
 * Les mises à jour se font via withoutEvents() pour éviter les boucles infinies.
 */
class LeadTiersSyncService
{
    /**
     * Mapping Lead → Tiers : lead_field => tiers_field
     */
    private const LEAD_TO_TIERS = [
        'email'               => 'email',
        'telephone'           => 'telephone',
        'entreprise'          => 'raison_sociale',
        'taille'              => 'taille',
        'ville_id'            => 'ville_id',
        'source_leads_id'     => 'source_leads_id',
        'secteur_activite_id' => 'secteur_activite_id',
        'note_interne'        => 'notes',
    ];

    /**
     * Mapping Tiers → Lead : tiers_field => lead_field
     */
    private const TIERS_TO_LEAD = [
        'email'               => 'email',
        'telephone'           => 'telephone',
        'raison_sociale'      => 'entreprise',
        'taille'              => 'taille',
        'ville_id'            => 'ville_id',
        'source_leads_id'     => 'source_leads_id',
        'secteur_activite_id' => 'secteur_activite_id',
        'notes'               => 'note_interne',
    ];

    /**
     * Propager les champs modifiés d'un Lead vers son Tiers lié.
     * Ne propage que les champs présents dans $updatedData.
     */
    public function syncTiersFromLead(Lead $lead, array $updatedData): void
    {
        $tiers = $this->findTiersForLead($lead);
        if (!$tiers) {
            return;
        }

        $payload = [];
        foreach (self::LEAD_TO_TIERS as $leadField => $tiersField) {
            if (array_key_exists($leadField, $updatedData)) {
                $payload[$tiersField] = $updatedData[$leadField];
            }
        }

        if (empty($payload)) {
            return;
        }

        Tiers::withoutEvents(fn () => $tiers->update($payload));
    }

    /**
     * Propager les champs modifiés d'un Tiers vers son Lead lié.
     * Ne propage que les champs présents dans $updatedData.
     */
    public function syncLeadFromTiers(Tiers $tiers, array $updatedData): void
    {
        $lead = $this->findLeadForTiers($tiers);
        if (!$lead) {
            return;
        }

        $payload = [];
        foreach (self::TIERS_TO_LEAD as $tiersField => $leadField) {
            if (array_key_exists($tiersField, $updatedData)) {
                $payload[$leadField] = $updatedData[$tiersField];
            }
        }

        if (empty($payload)) {
            return;
        }

        Lead::withoutEvents(fn () => $lead->update($payload));
    }

    /**
     * Trouver le Tiers associé à un Lead.
     * Priorité : tiers_id direct → Opportunite → email → téléphone
     */
    private function findTiersForLead(Lead $lead): ?Tiers
    {
        // 1. Lien direct via tiers_id (si la colonne existe)
        if (Schema::hasColumn('leads', 'tiers_id')) {
            $tiersId = $lead->getAttribute('tiers_id');
            if ($tiersId) {
                $tiers = Tiers::find($tiersId);
                if ($tiers) {
                    return $tiers;
                }
            }
        }

        // 2. Via opportunité commune
        $tiers = $lead->opportunites()
            ->whereNotNull('tiers_id')
            ->with('tiers')
            ->latest()
            ->first()
            ?->tiers;
        if ($tiers) {
            return $tiers;
        }

        // 3. Par email
        if ($lead->email) {
            $tiers = Tiers::where('email', $lead->email)->first();
            if ($tiers) {
                return $tiers;
            }
        }

        // 4. Par téléphone
        if ($lead->telephone) {
            $tiers = Tiers::where('telephone', $lead->telephone)->first();
            if ($tiers) {
                return $tiers;
            }
        }

        return null;
    }

    /**
     * Trouver le Lead associé à un Tiers.
     * Priorité : tiers_id direct → Opportunite → email → téléphone
     */
    private function findLeadForTiers(Tiers $tiers): ?Lead
    {
        // 1. Lien direct via tiers_id sur la table leads (si la colonne existe)
        if (Schema::hasColumn('leads', 'tiers_id')) {
            $lead = Lead::where('tiers_id', $tiers->id)->latest()->first();
            if ($lead) {
                return $lead;
            }
        }

        // 2. Via opportunité commune
        $lead = $tiers->opportunites()
            ->whereNotNull('lead_id')
            ->with('lead')
            ->latest()
            ->first()
            ?->lead;
        if ($lead) {
            return $lead;
        }

        // 3. Par email
        if ($tiers->email) {
            $lead = Lead::where('email', $tiers->email)->latest()->first();
            if ($lead) {
                return $lead;
            }
        }

        // 4. Par téléphone
        if ($tiers->telephone) {
            $lead = Lead::where('telephone', $tiers->telephone)->latest()->first();
            if ($lead) {
                return $lead;
            }
        }

        return null;
    }
}
