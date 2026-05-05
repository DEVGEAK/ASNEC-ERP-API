<?php

namespace Asnec\Crm\App\Services;

use App\Traits\AuthUserTrait;
use Asnec\Crm\App\Interfaces\SuiviRelanceTiersInterface;
use Asnec\Crm\App\Jobs\RappelRelancePonctuelJob;
use Asnec\Crm\App\Models\SuiviRelanceTiers;
use Asnec\Crm\App\Models\Lead;
use Asnec\Crm\App\Models\Opportunite;
use Illuminate\Support\Facades\DB;

class SuiviRelanceTiersService implements SuiviRelanceTiersInterface
{
    use AuthUserTrait;

    public function getAllSuiviRelances()
    {
        return SuiviRelanceTiers::with([
            'tiers',
            'lead',
            'opportunite',
            'objetRelance',
            'created_by',
            'updated_by'
        ])->orderBy('date_prevue', 'desc')->get();
    }

    public function getSuiviRelance(int $id)
    {
        return SuiviRelanceTiers::with([
            'tiers',
            'lead',
            'opportunite',
            'objetRelance',
            'created_by',
            'updated_by'
        ])->findOrFail($id);
    }

    public function createSuiviRelance(array $data)
    {
        DB::beginTransaction();
        try {
            $relanceData = array_merge($data, [
                'created_by' => $this->getAuthenticatedUserId(),
            ]);

            $relance = SuiviRelanceTiers::create($relanceData);
            
            // Incrémenter les compteurs du lead si la relance est associée à un lead
            if (isset($data['lead_id']) && $data['lead_id']) {
                $lead = Lead::find($data['lead_id']);
                if ($lead) {
                    if (in_array($relance->statut, ['PLANIFIE', 'REPORTE'])) {
                        $lead->increment('nombre_relance_planifie');
                    } elseif ($relance->statut === 'REALISE') {
                        $lead->increment('nombre_relance_realise');
                    }
                    // ANNULE ne compte ni dans planifiées ni dans réalisées
                }
            }

            // Incrémenter les compteurs de l'opportunité si la relance est associée à une opportunité
            if (isset($data['opportunite_id']) && $data['opportunite_id']) {
                $opportunite = Opportunite::find($data['opportunite_id']);
                if ($opportunite) {
                    if (in_array($relance->statut, ['PLANIFIE', 'REPORTE'])) {
                        $opportunite->increment('nombre_relance_planifie');
                    } elseif ($relance->statut === 'REALISE') {
                        $opportunite->increment('nombre_relance_realise');
                    }
                    // ANNULE ne compte ni dans planifiées ni dans réalisées
                }
            }

            DB::commit();

            // Dispatcher le rappel ponctuel si la relance est planifiée dans le futur
            if (in_array($relance->statut, ['PLANIFIE', 'REPORTE']) && $relance->date_prevue?->isFuture()) {
                RappelRelancePonctuelJob::dispatch($relance->id)
                    ->delay($relance->date_prevue);
            }

            return $relance->load([
                'tiers',
                'lead',
                'opportunite',
                'objetRelance',
                'created_by'
            ]);
        } catch (\Exception $e) {
            DB::rollBack();
            throw $e;
        }
    }

    public function updateSuiviRelance(array $data, int $id)
    {
        DB::beginTransaction();
        try {
            $relance = SuiviRelanceTiers::findOrFail($id);
            $oldStatut    = $relance->statut;
            $oldDatePrevue = $relance->date_prevue?->toDateTimeString();
            $oldLeadId = $relance->lead_id;
            $newLeadId = $data['lead_id'] ?? $relance->lead_id;
            $oldOpportuniteId = $relance->opportunite_id;
            $newOpportuniteId = $data['opportunite_id'] ?? $relance->opportunite_id;

            $newStatut    = $data['statut'] ?? $oldStatut;
            $newDatePrevue = $data['date_prevue'] ?? $oldDatePrevue;

            // Si la date_prevue ou le statut change, reset le flag ponctuel
            $datePrevueChanged = $newDatePrevue !== $oldDatePrevue;
            $statutChanged     = $newStatut !== $oldStatut;
            if ($datePrevueChanged || $statutChanged) {
                $data['rappel_ponctuel_envoye'] = false;
            }

            $updateData = array_merge($data, [
                'updated_by' => $this->getAuthenticatedUserId(),
            ]);

            $relance->update($updateData);

            // Gérer les changements de statut pour les leads
            $leadId = $newLeadId ?? $oldLeadId;
            if ($leadId) {
                $lead = Lead::find($leadId);
                if ($lead) {
                    // Si le statut a changé
                    if (isset($data['statut']) && $data['statut'] !== $oldStatut) {
                        // Décrémenter l'ancien statut
                        if (in_array($oldStatut, ['PLANIFIE', 'REPORTE'])) {
                            $lead->decrement('nombre_relance_planifie');
                        } elseif ($oldStatut === 'REALISE') {
                            $lead->decrement('nombre_relance_realise');
                        }
                        // ANNULE ne compte pas, donc pas de décrémentation nécessaire

                        // Incrémenter le nouveau statut
                        if (in_array($data['statut'], ['PLANIFIE', 'REPORTE'])) {
                            $lead->increment('nombre_relance_planifie');
                        } elseif ($data['statut'] === 'REALISE') {
                            $lead->increment('nombre_relance_realise');
                        }
                        // ANNULE ne compte pas, donc pas d'incrémentation
                    }
                }
            }

            // Gérer les changements de statut pour les opportunités
            // Logique cumulative : une relance planifiée reste dans planifiée même si elle est réalisée
            $opportuniteId = $newOpportuniteId ?? $oldOpportuniteId;
            if ($opportuniteId) {
                $opportunite = Opportunite::find($opportuniteId);
                if ($opportunite) {
                    // Si le statut a changé
                    if (isset($data['statut']) && $data['statut'] !== $oldStatut) {
                        // Gestion des planifiées (cumulatif)
                        // Si on passe de non-planifié à planifié : incrémenter
                        if (!in_array($oldStatut, ['PLANIFIE', 'REPORTE']) && in_array($data['statut'], ['PLANIFIE', 'REPORTE'])) {
                            $opportunite->increment('nombre_relance_planifie');
                        }
                        // Note : Si on passe de PLANIFIE à REALISE, on garde le +1 planifiée (cumulatif)
                        // Note : Si on passe de PLANIFIE à ANNULE, on garde le +1 planifiée (ne pas décrémenter)

                        // Gestion des réalisées (cumulatif)
                        // Si on passe de non-réalisé à réalisé : incrémenter
                        if ($oldStatut !== 'REALISE' && $data['statut'] === 'REALISE') {
                            $opportunite->increment('nombre_relance_realise');
                        }
                        // Si on passe de réalisé à non-réalisé (sauf ANNULE) : décrémenter
                        // Exception : si on passe de REALISE à PLANIFIE, on garde réalisée (car elle a été réalisée avant)
                        if ($oldStatut === 'REALISE' && $data['statut'] !== 'REALISE' && $data['statut'] !== 'ANNULE' && !in_array($data['statut'], ['PLANIFIE', 'REPORTE'])) {
                            $opportunite->decrement('nombre_relance_realise');
                        }
                        // Note : Si on passe de REALISE à ANNULE, on garde le +1 réalisée (ne pas décrémenter)
                    }
                }
            }

            DB::commit();

            // Redispatcher le rappel ponctuel si la date ou le statut a changé vers PLANIFIE/REPORTE
            $relance->refresh();
            if (($datePrevueChanged || $statutChanged) &&
                in_array($relance->statut, ['PLANIFIE', 'REPORTE']) &&
                $relance->date_prevue?->isFuture()
            ) {
                RappelRelancePonctuelJob::dispatch($relance->id)
                    ->delay($relance->date_prevue);
            }

            return $relance->fresh([
                'tiers',
                'lead',
                'opportunite',
                'objetRelance',
                'created_by',
                'updated_by'
            ]);
        } catch (\Exception $e) {
            DB::rollBack();
            throw $e;
        }
    }

    public function deleteSuiviRelance(int $id)
    {
        DB::beginTransaction();
        try {
            $relance = SuiviRelanceTiers::findOrFail($id);
            $relance->delete();
            DB::commit();
            return $relance;
        } catch (\Exception $e) {
            DB::rollBack();
            throw $e;
        }
    }

    public function getRelancesByTiers(int $tiersId)
    {
        return SuiviRelanceTiers::byTiers($tiersId)
            ->with(['objetRelance', 'created_by'])
            ->orderBy('date_prevue', 'desc')
            ->get();
    }

    public function getRelancesByLead(int $leadId)
    {
        return SuiviRelanceTiers::byLead($leadId)
            ->with(['objetRelance', 'created_by'])
            ->orderBy('date_prevue', 'desc')
            ->get();
    }

    public function getRelancesByOpportunite(int $opportuniteId)
    {
        return SuiviRelanceTiers::byOpportunite($opportuniteId)
            ->with(['objetRelance', 'created_by'])
            ->orderBy('date_prevue', 'desc')
            ->get();
    }

    /**
     * Relances du jour : filtrées par date_prevue (peu importe le statut).
     */
    public function getRelancesDuJour(string $date)
    {
        return SuiviRelanceTiers::whereDate('date_prevue', $date)
            ->with([
                'tiers:id,raison_sociale,nom,prenom',
                'lead:id,entreprise,nom_complet',
                'opportunite:id,nom_opportunite',
                'objetRelance:id,name'
            ])
            ->orderBy('date_prevue')
            ->get();
    }
}


