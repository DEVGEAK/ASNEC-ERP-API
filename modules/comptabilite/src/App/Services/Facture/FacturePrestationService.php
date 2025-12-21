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
            $facture = Facture::with('tiers.ville.pays')->findOrFail($factureId);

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

            // Calculer automatiquement les taxes selon la position fiscale du tiers
            $this->calculateAndAddTaxesToPrestation(
                $prestation->id,
                $prestationData['prestation_id'],
                $prestationData['montant_prestation'] ?? 0,
                $prestationData['quantity'] ?? 1,
                $facture->tiers
            );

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

            // Recalculer automatiquement les taxes selon la position fiscale du tiers
            // Supprimer les taxes existantes
            FacturePrestationTaxe::where('facture_prestation_id', $prestationId)->delete();
            
            // Charger la facture avec le tiers
            $facture = $prestation->facture()->with('tiers.ville.pays')->first();
            if ($facture && $facture->tiers) {
                $this->calculateAndAddTaxesToPrestation(
                    $prestationId,
                    $prestation->prestation_id,
                    $prestation->montant_prestation,
                    $prestation->quantity,
                    $facture->tiers
                );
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
     * Calculer et ajouter les taxes à une prestation selon la position fiscale du tiers
     * 
     * ALGORITHME COMPLET :
     * 1. Récupérer les taxes de la catégorie de prestation
     * 2. Filtrer par position fiscale du tiers (si définie)
     * 3. Calculer les montants avec hiérarchie parent/enfant
     * 4. Utiliser taux_specifique si disponible dans position_fiscale_taxe
     * 
     * @param int $facturePrestationId ID de la prestation facture
     * @param int $prestationId ID de la prestation
     * @param float $montantHT Montant HT unitaire
     * @param int $quantity Quantité
     * @param \Asnec\Crm\App\Models\Tiers|null $tiers Le tiers associé à la facture
     */
    private function calculateAndAddTaxesToPrestation(
        int $facturePrestationId,
        int $prestationId,
        float $montantHT,
        int $quantity,
        $tiers
    ): void {
        try {
            $montantLigne = $montantHT * $quantity;
            $isDebugMode = config('app.debug');
            
            if ($isDebugMode) {
                \Log::debug('FacturePrestationService: calculateAndAddTaxesToPrestation called', [
                    'facture_prestation_id' => $facturePrestationId,
                    'prestation_id' => $prestationId,
                    'montant_ht' => $montantHT,
                    'quantity' => $quantity,
                    'tiers_id' => $tiers?->id,
                    'position_fiscale_id' => $tiers?->position_fiscale_id,
                ]);
            }
            
            // Récupérer la prestation avec sa catégorie
            $prestation = \Asnec\Referentiels\App\Models\Prestation::with('categoriePrestation')->find($prestationId);
            if (!$prestation || !$prestation->categoriePrestation) {
                if ($isDebugMode) {
                    \Log::debug('FacturePrestationService: Prestation or category not found', [
                        'prestation_id' => $prestationId
                    ]);
                }
                return; // Pas de catégorie = pas de taxes
            }
            
            $categoriePrestationId = $prestation->categoriePrestation->id;
            
            // ====================================================
            // ÉTAPE 1 : Vérifier la position fiscale du tiers
            // ====================================================
            $positionFiscaleId = $tiers?->position_fiscale_id;
            $taxesApplicablesIds = [];
            $allTaxesPosition = collect(); // Initialiser pour qu'il soit accessible partout
            
            if ($positionFiscaleId) {
                // RÈGLE : Si position_fiscale_id existe, utiliser UNIQUEMENT les taxes de la position fiscale
                // Pas de comparaison avec les taxes de la catégorie de prestation
                
                // Récupérer TOUTES les taxes de la position fiscale (sans filtrage par pays)
                $allTaxesPosition = DB::table('position_fiscale_taxe')
                    ->where('position_fiscale_id', $positionFiscaleId)
                    ->get();
                
                \Log::info('FacturePrestationService: Toutes les taxes de la position fiscale', [
                    'position_fiscale_id' => $positionFiscaleId,
                    'all_taxes_count' => $allTaxesPosition->count(),
                    'all_taxes' => $allTaxesPosition->map(function ($tax) {
                        return [
                            'id' => $tax->id,
                            'taxe_id' => $tax->taxe_id,
                            'taux_specifique' => $tax->taux_specifique,
                        ];
                    })->toArray()
                ]);
                
                // Extraire les IDs des taxes de la position fiscale
                $taxesApplicablesIds = $allTaxesPosition
                    ->pluck('taxe_id')
                    ->map(function ($id) {
                        return (int) $id;
                    })
                    ->unique()
                    ->values()
                    ->toArray();
                
                \Log::info('FacturePrestationService: Utilisation des taxes de la position fiscale (sans comparaison avec catégorie)', [
                    'position_fiscale_id' => $positionFiscaleId,
                    'taxes_applicables' => $taxesApplicablesIds,
                    'taxes_applicables_count' => count($taxesApplicablesIds)
                ]);
                
                if (empty($taxesApplicablesIds)) {
                    \Log::warning('FacturePrestationService: Position fiscale sans taxes', [
                        'position_fiscale_id' => $positionFiscaleId
                    ]);
                }
            } else {
                // Si position_fiscale_id IS NULL : utiliser les taxes de la catégorie de prestation
                $taxesCategorieIds = DB::table('taxe_categorie_prestation')
                    ->where('categorie_prestation_id', $categoriePrestationId)
                    ->pluck('taxe_id')
                    ->map(function ($id) {
                        return (int) $id;
                    })
                    ->unique()
                    ->values()
                    ->toArray();
                
                \Log::info('FacturePrestationService: Taxes de la catégorie (pas de position fiscale)', [
                    'categorie_prestation_id' => $categoriePrestationId,
                    'taxes_categorie_ids' => $taxesCategorieIds,
                    'count' => count($taxesCategorieIds)
                ]);
                
                if (empty($taxesCategorieIds)) {
                    \Log::warning('FacturePrestationService: No taxes found for category', [
                        'categorie_prestation_id' => $categoriePrestationId,
                        'prestation_id' => $prestationId
                    ]);
                    return; // Pas de taxes pour cette catégorie
                }
                
                $taxesApplicablesIds = $taxesCategorieIds;
            }
            
            if (empty($taxesApplicablesIds)) {
                \Log::warning('FacturePrestationService: No applicable taxes found', [
                    'position_fiscale_id' => $positionFiscaleId,
                    'categorie_prestation_id' => $categoriePrestationId,
                    'prestation_id' => $prestationId
                ]);
                return;
            }
            
            // ====================================================
            // ÉTAPE 3 : Récupérer les détails des taxes avec taux spécifiques
            // ====================================================
            $taxesQuery = \Asnec\Comptabilite\App\Models\Taxe::whereIn('id', $taxesApplicablesIds)
                ->with('enfants');
            
            // Récupérer les taux spécifiques depuis position_fiscale_taxe
            $taxesAvecTauxSpecifiques = [];
            if ($positionFiscaleId && $allTaxesPosition->isNotEmpty()) {
                // Utiliser la collection déjà chargée et filtrer par taxes applicables
                foreach ($allTaxesPosition as $pft) {
                    if (in_array((int)$pft->taxe_id, $taxesApplicablesIds)) {
                        // Si plusieurs entrées pour la même taxe, prendre la première
                        if (!isset($taxesAvecTauxSpecifiques[$pft->taxe_id])) {
                            $taxesAvecTauxSpecifiques[$pft->taxe_id] = $pft;
                        }
                    }
                }
                
                \Log::info('FacturePrestationService: Taux spécifiques récupérés', [
                    'taxes_avec_taux_specifiques' => array_map(function ($pft) {
                        return [
                            'taxe_id' => $pft->taxe_id,
                            'taux_specifique' => $pft->taux_specifique,
                        ];
                    }, $taxesAvecTauxSpecifiques)
                ]);
            }
            
            $taxes = $taxesQuery->get();
            
            // Filtrer uniquement les taxes PARENTES (celles sans parent_id)
            $taxesParentes = $taxes->whereNull('parent_id');
            
            // ====================================================
            // ÉTAPE 4A : Calculer et créer les taxes PARENTES
            // ====================================================
            $taxesParentesCreees = [];
            
            foreach ($taxesParentes as $taxeParente) {
                // Déterminer le taux à utiliser selon la position fiscale
                // Si taux_specifique existe et n'est pas NULL, l'utiliser, sinon utiliser le taux de la taxe
                $tauxSpecifique = null;
                $taxePosFiscaleId = null;
                $tauSpfPosition = null;
                
                if ($positionFiscaleId && isset($taxesAvecTauxSpecifiques[$taxeParente->id])) {
                    $pft = $taxesAvecTauxSpecifiques[$taxeParente->id];
                    $taxePosFiscaleId = $pft->id; // ID de position_fiscale_taxe
                    // taux_specifique peut être NULL ou une valeur numérique
                    if ($pft->taux_specifique !== null && $pft->taux_specifique !== '') {
                        $tauxSpecifique = (float) $pft->taux_specifique;
                        $tauSpfPosition = $tauxSpecifique;
                    }
                }
                
                // Utiliser taux_specifique si défini, sinon utiliser le taux normal de la taxe
                $tauxAAppliquer = $tauxSpecifique !== null ? $tauxSpecifique : (float) $taxeParente->taux;
                
                // Calculer le montant
                $montantTaxeParente = ($montantLigne * (float)$tauxAAppliquer) / 100;
                
                // Créer la taxe parente
                $factureTaxeParente = FacturePrestationTaxe::create([
                    'facture_prestation_id' => $facturePrestationId,
                    'taxe_id' => $taxeParente->id,
                    'taxe_pos_fiscale_id' => $taxePosFiscaleId,
                    'montant_taxe' => $montantTaxeParente,
                    'taux' => $tauxAAppliquer,
                    'tau_spf_position' => $tauSpfPosition,
                    'is_parent' => true,
                    'parent_taxe_id' => null,
                    'created_by' => Auth::id()
                ]);
                
                $taxesParentesCreees[$taxeParente->id] = [
                    'facture_taxe' => $factureTaxeParente,
                    'montant' => $montantTaxeParente,
                ];
                
                if ($isDebugMode) {
                    \Log::debug('FacturePrestationService: Taxe parente créée', [
                        'taxe_id' => $taxeParente->id,
                        'code_taxe' => $taxeParente->code_taxe,
                        'taux_normal' => $taxeParente->taux,
                        'taux_specifique' => $tauxSpecifique,
                        'taux_applique' => $tauxAAppliquer,
                        'montant' => $montantTaxeParente,
                        'enfants_count' => $taxeParente->enfants->count()
                    ]);
                }
            }
            
            // ====================================================
            // ÉTAPE 4B : Calculer et créer les taxes ENFANTS
            // Pour chaque taxe parente créée, récupérer ses enfants
            // ====================================================
            $totalTaxesEnfants = 0;
            
            foreach ($taxesParentesCreees as $taxeParenteId => $taxeParenteData) {
                // Récupérer la taxe parente pour accéder à ses enfants
                $taxeParente = $taxes->firstWhere('id', $taxeParenteId);
                
                if (!$taxeParente || !$taxeParente->enfants || $taxeParente->enfants->isEmpty()) {
                    continue; // Pas d'enfants pour cette taxe parente
                }
                
                // Pour chaque enfant de cette taxe parente
                foreach ($taxeParente->enfants as $taxeEnfant) {
                    // Les enfants héritent automatiquement de la permission du parent
                    // Si la taxe parente est autorisée, tous ses enfants sont applicables
                    
                    $montantTaxeParente = $taxeParenteData['montant'];
                    $factureTaxeParente = $taxeParenteData['facture_taxe'];
                    
                    // Utiliser taux_applicable_parent pour calculer sur le montant de la taxe parente
                    $tauxSurParent = $taxeEnfant->taux_applicable_parent ?? $taxeEnfant->taux;
                    
                    // Calculer le montant de la taxe enfant sur le montant de la taxe parente
                    $montantTaxeEnfant = ($montantTaxeParente * (float)$tauxSurParent) / 100;
                    
                    // Créer la taxe enfant
                    FacturePrestationTaxe::create([
                        'facture_prestation_id' => $facturePrestationId,
                        'taxe_id' => $taxeEnfant->id,
                        'montant_taxe' => $montantTaxeEnfant,
                        'taux' => $tauxSurParent,
                        'is_parent' => false,
                        'parent_taxe_id' => $factureTaxeParente->id,
                        'created_by' => Auth::id()
                    ]);
                    
                    $totalTaxesEnfants++;
                    
                    if ($isDebugMode) {
                        \Log::debug('FacturePrestationService: Taxe enfant créée', [
                            'taxe_id' => $taxeEnfant->id,
                            'code_taxe' => $taxeEnfant->code_taxe,
                            'nom_taxe' => $taxeEnfant->nom_taxe,
                            'parent_id' => $taxeParenteId,
                            'parent_code' => $taxeParente->code_taxe,
                            'taux_sur_parent' => $tauxSurParent,
                            'montant_taxe_parente' => $montantTaxeParente,
                            'montant_taxe_enfant' => $montantTaxeEnfant
                        ]);
                    }
                }
            }
            
            if ($isDebugMode) {
                \Log::info('FacturePrestationService: Taxes calculées et créées', [
                    'facture_prestation_id' => $facturePrestationId,
                    'taxes_parentes' => count($taxesParentesCreees),
                    'taxes_enfants' => $totalTaxesEnfants
                ]);
            }
            
        } catch (\Exception $e) {
            \Log::error('FacturePrestationService: Error in calculateAndAddTaxesToPrestation', [
                'facture_prestation_id' => $facturePrestationId,
                'error' => $e->getMessage(),
                'trace' => $e->getTraceAsString()
            ]);
            throw $e;
        }
    }
    
    /**
     * Ajouter les taxes à une prestation (ancienne méthode - conservée pour compatibilité)
     * 
     * @deprecated Utiliser calculateAndAddTaxesToPrestation() à la place
     */
    private function addTaxesToPrestation(int $prestationId, array $taxesData, float $montantHT, int $quantity): void
    {
        // Cette méthode est conservée pour les mises à jour manuelles si nécessaire
        try {
            $montantLigne = $montantHT * $quantity;
            
            foreach ($taxesData as $taxeData) {
                if (!isset($taxeData['id']) || !isset($taxeData['taux'])) {
                    continue;
                }
                
                $montantTaxeParente = ($montantLigne * (float)$taxeData['taux']) / 100;
                
                $taxeParente = FacturePrestationTaxe::create([
                    'facture_prestation_id' => $prestationId,
                    'taxe_id' => $taxeData['id'],
                    'montant_taxe' => $montantTaxeParente,
                    'taux' => $taxeData['taux'],
                    'is_parent' => true,
                    'parent_taxe_id' => null,
                    'created_by' => Auth::id()
                ]);
                
                if (isset($taxeData['enfants']) && is_array($taxeData['enfants'])) {
                    foreach ($taxeData['enfants'] as $taxeEnfantData) {
                        if (!isset($taxeEnfantData['id']) || !isset($taxeEnfantData['taux'])) {
                            continue;
                        }
                        
                        $montantTaxeEnfant = ($montantTaxeParente * (float)$taxeEnfantData['taux']) / 100;
                        
                        FacturePrestationTaxe::create([
                            'facture_prestation_id' => $prestationId,
                            'taxe_id' => $taxeEnfantData['id'],
                            'montant_taxe' => $montantTaxeEnfant,
                            'taux' => $taxeEnfantData['taux'],
                            'is_parent' => false,
                            'parent_taxe_id' => $taxeParente->id,
                            'created_by' => Auth::id()
                        ]);
                    }
                }
            }
        } catch (\Exception $e) {
            \Log::error('FacturePrestationService: Error in addTaxesToPrestation', [
                'prestation_id' => $prestationId,
                'error' => $e->getMessage()
            ]);
            throw $e;
        }
    }
}

