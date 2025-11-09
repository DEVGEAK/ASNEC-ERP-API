<?php

namespace Asnec\Crm\App\Services;

use Asnec\Crm\App\Interfaces\IPropositionCommercialeService;
use Asnec\Crm\App\Models\Opportunite;
use Asnec\Crm\App\Models\Lead;
use Asnec\Crm\App\Models\HistoriqueOpportunite;
use Asnec\Crm\App\Models\HistoriqueLead;
use Asnec\Raa\App\Models\Facture;
use Asnec\Raa\App\Models\FacturePrestation;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Auth;

class PropositionCommercialeService implements IPropositionCommercialeService
{
    /**
     * Récupérer toutes les propositions commerciales (pro-forma)
     */
    public function getAllPropositionsCommerciales()
    {
        return Facture::with([
            'opportunite',
            'lead',
            'tiers',
            'facture_prestations.prestation',
            'modeReglement',
            'createdBy.agent.personne'
        ])
        ->where('type', 'proforma')
        ->orderBy('created_at', 'desc')
        ->get();
    }

    /**
     * Récupérer les propositions d'une opportunité spécifique
     */
    public function getPropositionsByOpportunite(int $opportuniteId)
    {
        return Facture::with([
            'opportunite',
            'lead',
            'tiers',
            'facture_prestations.prestation',
            'modeReglement',
            'createdBy.agent.personne'
        ])
        ->where('type', 'proforma')
        ->where('opportunite_id', $opportuniteId)
        ->orderBy('created_at', 'desc')
        ->get();
    }

    /**
     * Récupérer une proposition commerciale par son ID
     */
    public function getPropositionCommercialeById(int $id)
    {
        return Facture::with([
            'opportunite',
            'lead',
            'tiers',
            'facture_prestations.prestation',
            'modeReglement',
            'createdBy.agent.personne',
            'updatedBy.agent.personne'
        ])
        ->where('type', 'proforma')
        ->findOrFail($id);
    }

    /**
     * Créer une nouvelle proposition commerciale (facture pro-forma)
     */
    public function createPropositionCommerciale(array $data)
    {
        DB::beginTransaction();
        try {
            // Créer la facture pro-forma
            $facture = Facture::create([
                'opportunite_id' => $data['opportunite_id'] ?? null,
                'lead_id' => $data['lead_id'] ?? null,
                'tiers_id' => $data['tiers_id'] ?? null,
                'patient_id' => null, // Pas de patient pour les propositions CRM
                'reception_id' => null, // Pas de réception pour les propositions CRM
                'type' => 'proforma',
                'status' => 'en attente',
                'taux_applicable' => 'standard',
                'date_proposition' => $data['date_proposition'] ?? now()->format('Y-m-d'),
                'duree_validite' => $data['duree_validite'] ?? 30,
                'mode_reglement_id' => $data['mode_reglement_id'] ?? null,
                'date_expedition' => $data['date_expedition'] ?? null,
                'date_livraison' => $data['date_livraison'] ?? null,
                'taux_assurance' => $data['taux_assurance'] ?? 0,
                'montant_reduction' => $data['montant_reduction'] ?? 0,
                'note_public' => $data['note_public'] ?? null,
                'note_privee' => $data['note_privee'] ?? null,
                'titre' => $data['titre'] ?? null,
                'montant_total' => 0, // Sera calculé après l'ajout des prestations
                'montant_a_payer' => 0,
                'montant_paye' => 0,
                'montant_restant' => 0,
                'part_assureur' => 0,
                'part_client' => 0,
                'created_by' => Auth::id()
            ]);

            // Ajouter les prestations si fournies
            if (isset($data['prestations']) && is_array($data['prestations'])) {
                $montantTotal = 0;

                foreach ($data['prestations'] as $prestation) {
                    $montantPrestation = $prestation['montant_prestation'] ?? 0;
                    $quantity = $prestation['quantity'] ?? 1;
                    $montantTotal += $montantPrestation * $quantity;

                    FacturePrestation::create([
                        'facture_id' => $facture->id,
                        'prestation_id' => $prestation['prestation_id'],
                        'quantity' => $quantity,
                        'montant_prestation' => $montantPrestation,
                        'taux_applicable' => $prestation['taux_applicable'] ?? null,
                        'contenu' => $prestation['contenu'] ?? null,
                        'created_by' => Auth::id()
                    ]);
                }

                // Calculer les montants
                $montantReduction = $data['montant_reduction'] ?? 0;
                $montantAPayer = $montantTotal - $montantReduction;

                // Mettre à jour la facture avec les montants calculés
                $facture->update([
                    'montant_total' => $montantTotal,
                    'montant_a_payer' => $montantAPayer,
                    'montant_restant' => $montantAPayer,
                    'part_client' => $montantAPayer
                ]);
            }

            // Mettre à jour l'opportunité si elle existe
            if ($facture->opportunite_id) {
                $opportunite = Opportunite::find($facture->opportunite_id);
                if ($opportunite) {
                    // Enregistrer la création de la proposition commerciale dans l'historique
                    $description = "Proposition commerciale créée";
                    if ($facture->montant_total) {
                        $description .= " - Montant: " . number_format($facture->montant_total, 2, ',', ' ') . " €";
                    }
                    
                    HistoriqueOpportunite::log(
                        $opportunite->id,
                        'proposition_created',
                        null,
                        null,
                        null,
                        [
                            'entity_type' => 'proposition_commerciale',
                            'entity_id' => $facture->id,
                            'description' => $description,
                            'montant_total' => $facture->montant_total,
                            'montant_a_payer' => $facture->montant_a_payer,
                        ]
                    );

                    // Changer l'étape si nécessaire
                    if ($opportunite->etape_pipeline !== 'PROPOSITION') {
                        $ancienneEtape = $opportunite->etape_pipeline;
                        $opportunite->update([
                            'etape_pipeline' => 'PROPOSITION'
                        ]);
                        
                        // Créer l'historique de changement d'étape
                        HistoriqueOpportunite::log(
                            $opportunite->id,
                            'etape_changed',
                            'etape_pipeline',
                            $ancienneEtape,
                            'PROPOSITION',
                            [
                                'raison' => 'Proposition commerciale créée',
                                'facture_id' => $facture->id,
                                'montant_total' => $facture->montant_total
                            ]
                        );
                    }
                }
            }

            // Mettre à jour le lead si il existe
            if ($facture->lead_id) {
                $lead = Lead::find($facture->lead_id);
                
                // Incrémenter le compteur de propositions
                if ($lead) {
                    $lead->increment('nombre_proposition_effectuee');
                }
                
                if ($lead && $lead->etat_lead !== 'PROPOSITION') {
                    $ancienEtat = $lead->etat_lead;
                    $lead->update([
                        'etat_lead' => 'PROPOSITION',
                        'updated_by' => Auth::id(),
                        'date_derniere_interaction' => now()
                    ]);
                    
                    // Créer l'historique du lead avec raison
                    $raison = "Proposition commerciale créée (Facture #{$facture->id})";
                    $description = "État changé de {$ancienEtat} à PROPOSITION - {$raison}";
                    
                    HistoriqueLead::log(
                        $lead->id,
                        'status_changed',
                        $description,
                        [
                            'old_status' => $ancienEtat,
                            'new_status' => 'PROPOSITION',
                            'raison' => $raison,
                            'entity_type' => 'Facture',
                            'entity_id' => $facture->id,
                            'opportunite_id' => $facture->opportunite_id,
                            'montant_total' => $facture->montant_total
                        ]
                    );
                }
            }

            DB::commit();
            return $facture->load(['facture_prestations.prestation', 'opportunite', 'lead', 'tiers']);
        } catch (\Exception $e) {
            DB::rollBack();
            throw $e;
        }
    }

    /**
     * Mettre à jour une proposition commerciale
     */
    public function updatePropositionCommerciale(int $id, array $data)
    {
        DB::beginTransaction();
        try {
            $facture = Facture::where('type', 'proforma')->findOrFail($id);

            // Mettre à jour les informations de base
            $facture->update([
                'opportunite_id' => $data['opportunite_id'] ?? $facture->opportunite_id,
                'lead_id' => $data['lead_id'] ?? $facture->lead_id,
                'tiers_id' => $data['tiers_id'] ?? $facture->tiers_id,
                'date_proposition' => $data['date_proposition'] ?? $facture->date_proposition,
                'duree_validite' => $data['duree_validite'] ?? $facture->duree_validite,
                'mode_reglement_id' => $data['mode_reglement_id'] ?? $facture->mode_reglement_id,
                'date_expedition' => $data['date_expedition'] ?? $facture->date_expedition,
                'date_livraison' => $data['date_livraison'] ?? $facture->date_livraison,
                'taux_assurance' => $data['taux_assurance'] ?? $facture->taux_assurance,
                'montant_reduction' => $data['montant_reduction'] ?? $facture->montant_reduction,
                'note_public' => $data['note_public'] ?? $facture->note_public,
                'note_privee' => $data['note_privee'] ?? $facture->note_privee,
                'updated_by' => Auth::id()
            ]);

            // Mettre à jour les prestations si fournies
            if (isset($data['prestations']) && is_array($data['prestations'])) {
                // Supprimer les anciennes prestations
                FacturePrestation::where('facture_id', $facture->id)->delete();

                $montantTotal = 0;

                // Ajouter les nouvelles prestations
                foreach ($data['prestations'] as $prestation) {
                    $montantPrestation = $prestation['montant_prestation'] ?? 0;
                    $quantity = $prestation['quantity'] ?? 1;
                    $montantTotal += $montantPrestation * $quantity;

                    FacturePrestation::create([
                        'facture_id' => $facture->id,
                        'prestation_id' => $prestation['prestation_id'],
                        'quantity' => $quantity,
                        'montant_prestation' => $montantPrestation,
                        'taux_applicable' => $prestation['taux_applicable'] ?? null,
                        'contenu' => $prestation['contenu'] ?? null,
                        'created_by' => Auth::id()
                    ]);
                }

                // Recalculer les montants
                $montantReduction = $data['montant_reduction'] ?? 0;
                $montantAPayer = $montantTotal - $montantReduction;

                $facture->update([
                    'montant_total' => $montantTotal,
                    'montant_a_payer' => $montantAPayer,
                    'montant_restant' => $montantAPayer,
                    'part_client' => $montantAPayer
                ]);
            }

            // Enregistrer la modification dans l'historique de l'opportunité si applicable
            if ($facture->opportunite_id) {
                $description = "Proposition commerciale modifiée";
                if ($facture->montant_total) {
                    $description .= " - Montant: " . number_format($facture->montant_total, 2, ',', ' ') . " €";
                }
                
                HistoriqueOpportunite::log(
                    $facture->opportunite_id,
                    'proposition_updated',
                    null,
                    null,
                    null,
                    [
                        'entity_type' => 'proposition_commerciale',
                        'entity_id' => $facture->id,
                        'description' => $description,
                        'montant_total' => $facture->montant_total,
                        'montant_a_payer' => $facture->montant_a_payer,
                    ]
                );
            }

            DB::commit();
            return $facture->fresh(['facture_prestations.prestation', 'opportunite', 'lead', 'tiers']);
        } catch (\Exception $e) {
            DB::rollBack();
            throw $e;
        }
    }

    /**
     * Supprimer une proposition commerciale
     */
    public function deletePropositionCommerciale(int $id)
    {
        $facture = Facture::where('type', 'proforma')->findOrFail($id);
        return $facture->delete();
    }

    /**
     * Ajouter une prestation à une proposition
     */
    public function addPrestation(int $propositionId, array $data)
    {
        DB::beginTransaction();
        try {
            $facture = Facture::where('type', 'proforma')->findOrFail($propositionId);

            $prestation = FacturePrestation::create([
                'facture_id' => $propositionId,
                'prestation_id' => $data['prestation_id'],
                'quantity' => $data['quantity'] ?? 1,
                'montant_prestation' => $data['montant_prestation'] ?? 0,
                'taux_applicable' => $data['taux_applicable'] ?? null,
                'contenu' => $data['contenu'] ?? null,
                'created_by' => Auth::id()
            ]);

            // Recalculer les montants de la facture
            $this->recalculateMontants($facture);

            DB::commit();
            return $prestation->load('prestation');
        } catch (\Exception $e) {
            DB::rollBack();
            throw $e;
        }
    }

    /**
     * Mettre à jour une prestation
     */
    public function updatePrestation(int $prestationId, array $data)
    {
        DB::beginTransaction();
        try {
            $prestation = FacturePrestation::findOrFail($prestationId);
            
            $prestation->update([
                'prestation_id' => $data['prestation_id'] ?? $prestation->prestation_id,
                'quantity' => $data['quantity'] ?? $prestation->quantity,
                'montant_prestation' => $data['montant_prestation'] ?? $prestation->montant_prestation,
                'taux_applicable' => $data['taux_applicable'] ?? $prestation->taux_applicable,
                'contenu' => $data['contenu'] ?? $prestation->contenu,
                'updated_by' => Auth::id()
            ]);

            // Recalculer les montants de la facture
            $facture = Facture::findOrFail($prestation->facture_id);
            $this->recalculateMontants($facture);

            DB::commit();
            return $prestation->fresh('prestation');
        } catch (\Exception $e) {
            DB::rollBack();
            throw $e;
        }
    }

    /**
     * Supprimer une prestation
     */
    public function deletePrestation(int $prestationId)
    {
        DB::beginTransaction();
        try {
            $prestation = FacturePrestation::findOrFail($prestationId);
            $factureId = $prestation->facture_id;
            
            $prestation->delete();

            // Recalculer les montants de la facture
            $facture = Facture::findOrFail($factureId);
            $this->recalculateMontants($facture);

            DB::commit();
            return true;
        } catch (\Exception $e) {
            DB::rollBack();
            throw $e;
        }
    }

    /**
     * Convertir une proposition en facture définitive
     */
    public function convertToFacture(int $id)
    {
        DB::beginTransaction();
        try {
            $facture = Facture::where('type', 'proforma')->findOrFail($id);
            
            $facture->update([
                'type' => 'facture',
                'updated_by' => Auth::id()
            ]);

            DB::commit();
            return $facture->fresh(['facture_prestations.prestation', 'opportunite', 'lead', 'tiers']);
        } catch (\Exception $e) {
            DB::rollBack();
            throw $e;
        }
    }

    /**
     * Recalculer les montants d'une facture
     */
    private function recalculateMontants(Facture $facture)
    {
        $montantTotal = 0;
        $prestations = FacturePrestation::where('facture_id', $facture->id)->get();

        foreach ($prestations as $prestation) {
            $montantTotal += $prestation->montant_prestation * $prestation->quantity;
        }

        $montantReduction = $facture->montant_reduction ?? 0;
        $montantAPayer = $montantTotal - $montantReduction;

        $facture->update([
            'montant_total' => $montantTotal,
            'montant_a_payer' => $montantAPayer,
            'montant_restant' => $montantAPayer - ($facture->montant_paye ?? 0),
            'part_client' => $montantAPayer
        ]);
    }
}

