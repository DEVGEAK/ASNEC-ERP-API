<?php

namespace Asnec\Comptabilite\App\Services\Facture;

use Asnec\Comptabilite\App\Interfaces\Facture\IFacturePrestationService;
use Asnec\Comptabilite\App\Interfaces\Facture\IFactureCalculService;
use Asnec\Comptabilite\App\Models\Facture;
use Asnec\Comptabilite\App\Models\FacturePrestation;
use Asnec\Comptabilite\App\Models\FacturePrestationTaxe;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Auth;

class FacturePrestationService implements IFacturePrestationService
{
    protected IFactureCalculService $calculService;

    public function __construct(IFactureCalculService $calculService)
    {
        $this->calculService = $calculService;
    }

    /**
     * Ajouter une prestation à un document
     */
    public function addPrestation(int $factureId, array $prestationData)
    {
        DB::beginTransaction();
        try {
            $facture = Facture::findOrFail($factureId);

            $prestation = FacturePrestation::create([
                'facture_id' => $factureId,
                'prestation_id' => $prestationData['prestation_id'],
                'quantity' => $prestationData['quantity'] ?? 1,
                'montant_prestation' => $prestationData['montant_prestation'] ?? 0,
                'taux_applicable' => $prestationData['taux_applicable'] ?? null,
                'contenu' => $prestationData['contenu'] ?? null,
                'compte_comptable_id' => $prestationData['compte_comptable_id'] ?? null,
                'created_by' => Auth::id()
            ]);

            // Ajouter les taxes si fournies
            if (isset($prestationData['taxes']) && is_array($prestationData['taxes']) && !empty($prestationData['taxes'])) {
                \Log::info('FacturePrestationService: Adding taxes to prestation', [
                    'prestation_id' => $prestation->id,
                    'taxes_count' => count($prestationData['taxes']),
                    'taxes_data' => $prestationData['taxes']
                ]);
                $this->addTaxesToPrestation($prestation->id, $prestationData['taxes'], $prestationData['montant_prestation'] ?? 0, $prestationData['quantity'] ?? 1);
            } else {
                \Log::info('FacturePrestationService: No taxes provided', [
                    'prestation_id' => $prestation->id,
                    'has_taxes_key' => isset($prestationData['taxes']),
                    'taxes_is_array' => isset($prestationData['taxes']) && is_array($prestationData['taxes']),
                    'prestation_data_keys' => array_keys($prestationData)
                ]);
            }

            // Recalculer les montants
            $this->calculService->recalculateMontants($factureId);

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
            $factureId = $prestation->facture_id;

            $updateData = [];
            $allowedFields = ['prestation_id', 'quantity', 'montant_prestation', 'taux_applicable', 'contenu', 'compte_comptable_id'];
            foreach ($allowedFields as $field) {
                if (isset($data[$field])) {
                    $updateData[$field] = $data[$field];
                }
            }

            $prestation->update($updateData);

            // Mettre à jour les taxes si fournies
            if (isset($data['taxes'])) {
                // Supprimer les taxes existantes
                FacturePrestationTaxe::where('facture_prestation_id', $prestationId)->delete();
                
                // Ajouter les nouvelles taxes
                if (is_array($data['taxes']) && !empty($data['taxes'])) {
                    $this->addTaxesToPrestation($prestationId, $data['taxes'], $prestation->montant_prestation, $prestation->quantity);
                }
            }

            // Recalculer les montants
            $this->calculService->recalculateMontants($factureId);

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
    public function removePrestation(int $prestationId): bool
    {
        DB::beginTransaction();
        try {
            $prestation = FacturePrestation::findOrFail($prestationId);
            $factureId = $prestation->facture_id;
            $prestation->delete();

            // Recalculer les montants
            $this->calculService->recalculateMontants($factureId);

            DB::commit();
            return true;
        } catch (\Exception $e) {
            DB::rollBack();
            throw $e;
        }
    }

    /**
     * Ajouter les taxes à une prestation (avec recalcul backend)
     * 
     * @param int $prestationId ID de la prestation
     * @param array $taxesData Tableau des taxes (parentes avec enfants)
     * @param float $montantHT Montant HT de la prestation
     * @param int $quantity Quantité
     */
    private function addTaxesToPrestation(int $prestationId, array $taxesData, float $montantHT, int $quantity): void
    {
        try {
            $montantLigne = $montantHT * $quantity;
            
            \Log::info('FacturePrestationService: addTaxesToPrestation called', [
                'prestation_id' => $prestationId,
                'montantHT' => $montantHT,
                'quantity' => $quantity,
                'montantLigne' => $montantLigne,
                'taxes_count' => count($taxesData)
            ]);
            
            foreach ($taxesData as $taxeData) {
                // Vérifier que les données nécessaires sont présentes
                if (!isset($taxeData['id']) || !isset($taxeData['taux'])) {
                    \Log::warning('FacturePrestationService: Taxe data incomplete', ['taxe_data' => $taxeData]);
                    continue;
                }
                
                // Calculer le montant de la taxe parente sur le HT
                $montantTaxeParente = ($montantLigne * (float)$taxeData['taux']) / 100;
                
                \Log::info('FacturePrestationService: Creating parent tax', [
                    'prestation_id' => $prestationId,
                    'taxe_id' => $taxeData['id'],
                    'taux' => $taxeData['taux'],
                    'montant_taxe' => $montantTaxeParente
                ]);
                
                // Créer la taxe parente
                $taxeParente = FacturePrestationTaxe::create([
                    'facture_prestation_id' => $prestationId,
                    'taxe_id' => $taxeData['id'],
                    'montant_taxe' => $montantTaxeParente,
                    'taux' => $taxeData['taux'],
                    'is_parent' => true,
                    'parent_taxe_id' => null,
                    'created_by' => Auth::id()
                ]);
                
                \Log::info('FacturePrestationService: Parent tax created', ['taxe_id' => $taxeParente->id]);
                
                // Traiter les taxes enfants si elles existent
                if (isset($taxeData['enfants']) && is_array($taxeData['enfants']) && !empty($taxeData['enfants'])) {
                    foreach ($taxeData['enfants'] as $taxeEnfantData) {
                        if (!isset($taxeEnfantData['id']) || !isset($taxeEnfantData['taux'])) {
                            \Log::warning('FacturePrestationService: Enfant taxe data incomplete', ['taxe_enfant_data' => $taxeEnfantData]);
                            continue;
                        }
                        
                        // Calculer le montant de la taxe enfant sur le montant de la taxe parente
                        $montantTaxeEnfant = ($montantTaxeParente * (float)$taxeEnfantData['taux']) / 100;
                        
                        \Log::info('FacturePrestationService: Creating child tax', [
                            'prestation_id' => $prestationId,
                            'parent_taxe_id' => $taxeParente->id,
                            'taxe_id' => $taxeEnfantData['id'],
                            'taux' => $taxeEnfantData['taux'],
                            'montant_taxe' => $montantTaxeEnfant
                        ]);
                        
                        // Créer la taxe enfant
                        $taxeEnfant = FacturePrestationTaxe::create([
                            'facture_prestation_id' => $prestationId,
                            'taxe_id' => $taxeEnfantData['id'],
                            'montant_taxe' => $montantTaxeEnfant,
                            'taux' => $taxeEnfantData['taux'],
                            'is_parent' => false,
                            'parent_taxe_id' => $taxeParente->id,
                            'created_by' => Auth::id()
                        ]);
                        
                        \Log::info('FacturePrestationService: Child tax created', ['taxe_id' => $taxeEnfant->id]);
                    }
                }
            }
            
            \Log::info('FacturePrestationService: addTaxesToPrestation completed', ['prestation_id' => $prestationId]);
        } catch (\Exception $e) {
            \Log::error('FacturePrestationService: Error in addTaxesToPrestation', [
                'prestation_id' => $prestationId,
                'error' => $e->getMessage(),
                'trace' => $e->getTraceAsString()
            ]);
            throw $e;
        }
    }
}

