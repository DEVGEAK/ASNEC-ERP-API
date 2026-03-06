<?php

namespace Asnec\Facturation\App\Services;

use Asnec\Comptabilite\App\Models\Facture;
use Asnec\Comptabilite\App\Models\FacturePrestation;
use Asnec\Comptabilite\App\Models\FacturePrestationTaxe;
use Asnec\Comptabilite\App\Models\PlanComptableInstance;
use Asnec\Facturation\App\Interfaces\IFacturationCalculService;
use Asnec\Facturation\App\Interfaces\IFacturationPrestationService;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class FacturationPrestationService implements IFacturationPrestationService
{
    public function __construct(
        protected IFacturationCalculService $calculService
    ) {
    }

    public function addPrestation(int $factureId, array $prestationData)
    {
        DB::beginTransaction();

        try {
            $facture = Facture::with('tiers.ville.pays')->findOrFail($factureId);

            // Compte comptable toujours résolu depuis la catégorie prestation (rien pris depuis la requête)
            $compteComptableId = $this->validateAndResolveCompte(
                (int) $prestationData['prestation_id'],
                $facture->tag,
                $facture->type
            );

            $prestation = FacturePrestation::create([
                'facture_id' => $factureId,
                'prestation_id' => $prestationData['prestation_id'],
                'quantity' => $prestationData['quantity'] ?? 1,
                'montant_prestation' => $prestationData['montant_prestation'] ?? 0,
                'taux_applicable' => $prestationData['taux_applicable'] ?? null,
                'contenu' => $prestationData['contenu'] ?? null,
                'compte_comptable_id' => $compteComptableId,
                'created_by' => Auth::id(),
            ]);

            $this->calculateAndAddTaxesToPrestation(
                $prestation->id,
                $prestationData['prestation_id'],
                $prestationData['montant_prestation'] ?? 0,
                $prestationData['quantity'] ?? 1,
                $facture->tiers
            );

            $this->calculService->recalculateMontants($factureId);

            DB::commit();

            return $prestation->load('prestation');
        } catch (\Exception $e) {
            DB::rollBack();
            throw $e;
        }
    }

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

            FacturePrestationTaxe::where('facture_prestation_id', $prestationId)->delete();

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

            $this->calculService->recalculateMontants($factureId);

            DB::commit();

            return $prestation->fresh('prestation');
        } catch (\Exception $e) {
            DB::rollBack();
            throw $e;
        }
    }

    public function removePrestation(int $prestationId): bool
    {
        DB::beginTransaction();

        try {
            $prestation = FacturePrestation::findOrFail($prestationId);
            $factureId = $prestation->facture_id;
            $prestation->delete();

            $this->calculService->recalculateMontants($factureId);

            DB::commit();

            return true;
        } catch (\Exception $e) {
            DB::rollBack();
            throw $e;
        }
    }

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
                \Log::debug('FacturationPrestationService: calculateAndAddTaxesToPrestation called', [
                    'facture_prestation_id' => $facturePrestationId,
                    'prestation_id' => $prestationId,
                    'montant_ht' => $montantHT,
                    'quantity' => $quantity,
                    'tiers_id' => $tiers?->id,
                    'position_fiscale_id' => $tiers?->position_fiscale_id,
                ]);
            }

            $prestation = \Asnec\Referentiels\App\Models\Prestation::with('categoriePrestation')->find($prestationId);
            if (!$prestation || !$prestation->categoriePrestation) {
                if ($isDebugMode) {
                    \Log::debug('FacturationPrestationService: Prestation or category not found', [
                        'prestation_id' => $prestationId,
                    ]);
                }
                return;
            }

            $categoriePrestationId = $prestation->categoriePrestation->id;
            $positionFiscaleId = $tiers?->position_fiscale_id;
            $taxesApplicablesIds = [];
            $allTaxesPosition = collect();

            if ($positionFiscaleId) {
                $allTaxesPosition = DB::table('position_fiscale_taxe')
                    ->where('position_fiscale_id', $positionFiscaleId)
                    ->get();

                \Log::info('FacturationPrestationService: Toutes les taxes de la position fiscale', [
                    'position_fiscale_id' => $positionFiscaleId,
                    'all_taxes_count' => $allTaxesPosition->count(),
                    'all_taxes' => $allTaxesPosition->map(function ($tax) {
                        return [
                            'id' => $tax->id,
                            'taxe_id' => $tax->taxe_id,
                            'taux_specifique' => $tax->taux_specifique,
                        ];
                    })->toArray(),
                ]);

                $taxesApplicablesIds = $allTaxesPosition
                    ->pluck('taxe_id')
                    ->map(function ($id) {
                        return (int) $id;
                    })
                    ->unique()
                    ->values()
                    ->toArray();

                \Log::info('FacturationPrestationService: Utilisation des taxes de la position fiscale', [
                    'position_fiscale_id' => $positionFiscaleId,
                    'taxes_applicables' => $taxesApplicablesIds,
                    'taxes_applicables_count' => count($taxesApplicablesIds),
                ]);

                if (empty($taxesApplicablesIds)) {
                    \Log::warning('FacturationPrestationService: Position fiscale sans taxes', [
                        'position_fiscale_id' => $positionFiscaleId,
                    ]);
                }
            } else {
                $taxesCategorieIds = DB::table('taxe_categorie_prestation')
                    ->where('categorie_prestation_id', $categoriePrestationId)
                    ->pluck('taxe_id')
                    ->map(function ($id) {
                        return (int) $id;
                    })
                    ->unique()
                    ->values()
                    ->toArray();

                \Log::info('FacturationPrestationService: Taxes de la categorie', [
                    'categorie_prestation_id' => $categoriePrestationId,
                    'taxes_categorie_ids' => $taxesCategorieIds,
                    'count' => count($taxesCategorieIds),
                ]);

                if (empty($taxesCategorieIds)) {
                    \Log::warning('FacturationPrestationService: No taxes found for category', [
                        'categorie_prestation_id' => $categoriePrestationId,
                        'prestation_id' => $prestationId,
                    ]);
                    return;
                }

                $taxesApplicablesIds = $taxesCategorieIds;
            }

            if (empty($taxesApplicablesIds)) {
                \Log::warning('FacturationPrestationService: No applicable taxes found', [
                    'position_fiscale_id' => $positionFiscaleId,
                    'categorie_prestation_id' => $categoriePrestationId,
                    'prestation_id' => $prestationId,
                ]);
                return;
            }

            $taxesQuery = \Asnec\Comptabilite\App\Models\Taxe::whereIn('id', $taxesApplicablesIds)
                ->with('enfants');

            $taxesAvecTauxSpecifiques = [];
            if ($positionFiscaleId && $allTaxesPosition->isNotEmpty()) {
                foreach ($allTaxesPosition as $pft) {
                    if (in_array((int) $pft->taxe_id, $taxesApplicablesIds, true) && !isset($taxesAvecTauxSpecifiques[$pft->taxe_id])) {
                        $taxesAvecTauxSpecifiques[$pft->taxe_id] = $pft;
                    }
                }

                \Log::info('FacturationPrestationService: Taux specifiques recuperes', [
                    'taxes_avec_taux_specifiques' => array_map(function ($pft) {
                        return [
                            'taxe_id' => $pft->taxe_id,
                            'taux_specifique' => $pft->taux_specifique,
                        ];
                    }, $taxesAvecTauxSpecifiques),
                ]);
            }

            $taxes = $taxesQuery->get();
            $taxesParentes = $taxes->whereNull('parent_id');
            $taxesParentesCreees = [];

            foreach ($taxesParentes as $taxeParente) {
                $tauxSpecifique = null;
                $taxePosFiscaleId = null;
                $tauSpfPosition = null;

                if ($positionFiscaleId && isset($taxesAvecTauxSpecifiques[$taxeParente->id])) {
                    $pft = $taxesAvecTauxSpecifiques[$taxeParente->id];
                    $taxePosFiscaleId = $pft->id;

                    if ($pft->taux_specifique !== null && $pft->taux_specifique !== '') {
                        $tauxSpecifique = (float) $pft->taux_specifique;
                        $tauSpfPosition = $tauxSpecifique;
                    }
                }

                $tauxAAppliquer = $tauxSpecifique !== null ? $tauxSpecifique : (float) $taxeParente->taux;
                $montantTaxeParente = ($montantLigne * (float) $tauxAAppliquer) / 100;

                $factureTaxeParente = FacturePrestationTaxe::create([
                    'facture_prestation_id' => $facturePrestationId,
                    'taxe_id' => $taxeParente->id,
                    'taxe_pos_fiscale_id' => $taxePosFiscaleId,
                    'montant_taxe' => $montantTaxeParente,
                    'taux' => $tauxAAppliquer,
                    'tau_spf_position' => $tauSpfPosition,
                    'is_parent' => true,
                    'parent_taxe_id' => null,
                    'created_by' => Auth::id(),
                ]);

                $taxesParentesCreees[$taxeParente->id] = [
                    'facture_taxe' => $factureTaxeParente,
                    'montant' => $montantTaxeParente,
                ];

                if ($isDebugMode) {
                    \Log::debug('FacturationPrestationService: Taxe parente creee', [
                        'taxe_id' => $taxeParente->id,
                        'code_taxe' => $taxeParente->code_taxe,
                        'taux_normal' => $taxeParente->taux,
                        'taux_specifique' => $tauxSpecifique,
                        'taux_applique' => $tauxAAppliquer,
                        'montant' => $montantTaxeParente,
                        'enfants_count' => $taxeParente->enfants->count(),
                    ]);
                }
            }

            $totalTaxesEnfants = 0;

            foreach ($taxesParentesCreees as $taxeParenteId => $taxeParenteData) {
                $taxeParente = $taxes->firstWhere('id', $taxeParenteId);

                if (!$taxeParente || !$taxeParente->enfants || $taxeParente->enfants->isEmpty()) {
                    continue;
                }

                foreach ($taxeParente->enfants as $taxeEnfant) {
                    $montantTaxeParente = $taxeParenteData['montant'];
                    $factureTaxeParente = $taxeParenteData['facture_taxe'];
                    $tauxSurParent = $taxeEnfant->taux_applicable_parent ?? $taxeEnfant->taux;
                    $montantTaxeEnfant = ($montantTaxeParente * (float) $tauxSurParent) / 100;

                    FacturePrestationTaxe::create([
                        'facture_prestation_id' => $facturePrestationId,
                        'taxe_id' => $taxeEnfant->id,
                        'montant_taxe' => $montantTaxeEnfant,
                        'taux' => $tauxSurParent,
                        'is_parent' => false,
                        'parent_taxe_id' => $factureTaxeParente->id,
                        'created_by' => Auth::id(),
                    ]);

                    $totalTaxesEnfants++;

                    if ($isDebugMode) {
                        \Log::debug('FacturationPrestationService: Taxe enfant creee', [
                            'taxe_id' => $taxeEnfant->id,
                            'code_taxe' => $taxeEnfant->code_taxe,
                            'nom_taxe' => $taxeEnfant->nom_taxe,
                            'parent_id' => $taxeParenteId,
                            'parent_code' => $taxeParente->code_taxe,
                            'taux_sur_parent' => $tauxSurParent,
                            'montant_taxe_parente' => $montantTaxeParente,
                            'montant_taxe_enfant' => $montantTaxeEnfant,
                        ]);
                    }
                }
            }

            if ($isDebugMode) {
                \Log::info('FacturationPrestationService: Taxes calculees et creees', [
                    'facture_prestation_id' => $facturePrestationId,
                    'taxes_parentes' => count($taxesParentesCreees),
                    'taxes_enfants' => $totalTaxesEnfants,
                ]);
            }
        } catch (\Exception $e) {
            \Log::error('FacturationPrestationService: Error in calculateAndAddTaxesToPrestation', [
                'facture_prestation_id' => $facturePrestationId,
                'error' => $e->getMessage(),
                'trace' => $e->getTraceAsString(),
            ]);
            throw $e;
        }
    }

    private function addTaxesToPrestation(int $prestationId, array $taxesData, float $montantHT, int $quantity): void
    {
        try {
            $montantLigne = $montantHT * $quantity;

            foreach ($taxesData as $taxeData) {
                if (!isset($taxeData['id']) || !isset($taxeData['taux'])) {
                    continue;
                }

                $montantTaxeParente = ($montantLigne * (float) $taxeData['taux']) / 100;

                $taxeParente = FacturePrestationTaxe::create([
                    'facture_prestation_id' => $prestationId,
                    'taxe_id' => $taxeData['id'],
                    'montant_taxe' => $montantTaxeParente,
                    'taux' => $taxeData['taux'],
                    'is_parent' => true,
                    'parent_taxe_id' => null,
                    'created_by' => Auth::id(),
                ]);

                if (isset($taxeData['enfants']) && is_array($taxeData['enfants'])) {
                    foreach ($taxeData['enfants'] as $taxeEnfantData) {
                        if (!isset($taxeEnfantData['id']) || !isset($taxeEnfantData['taux'])) {
                            continue;
                        }

                        $montantTaxeEnfant = ($montantTaxeParente * (float) $taxeEnfantData['taux']) / 100;

                        FacturePrestationTaxe::create([
                            'facture_prestation_id' => $prestationId,
                            'taxe_id' => $taxeEnfantData['id'],
                            'montant_taxe' => $montantTaxeEnfant,
                            'taux' => $taxeEnfantData['taux'],
                            'is_parent' => false,
                            'parent_taxe_id' => $taxeParente->id,
                            'created_by' => Auth::id(),
                        ]);
                    }
                }
            }
        } catch (\Exception $e) {
            \Log::error('FacturationPrestationService: Error in addTaxesToPrestation', [
                'prestation_id' => $prestationId,
                'error' => $e->getMessage(),
            ]);
            throw $e;
        }
    }

    /**
     * Valide que toutes les prestations ont une catégorie valide avec un compte comptable valide.
     * Lance ValidationException avec la liste des erreurs par prestation si au moins une est invalide.
     */
    public function validatePrestationsForFacture(array $prestations, ?string $tag, string $type): void
    {
        $errors = [];
        foreach ($prestations as $index => $item) {
            $prestationId = (int) ($item['prestation_id'] ?? 0);
            if ($prestationId <= 0) {
                continue;
            }
            try {
                $this->validateAndResolveCompte($prestationId, $tag, $type);
            } catch (ValidationException $e) {
                $first = $e->validator->errors()->first('prestation_id');
                $errors["prestations.{$index}"] = $first ?: $e->getMessage();
            }
        }
        if ($errors !== []) {
            throw ValidationException::withMessages($errors);
        }
    }

    /**
     * Valide la prestation (catégorie + compte comptable) et retourne le compte_comptable_id.
     * Lance ValidationException si la prestation n'a pas de catégorie, la catégorie n'a pas de compte vente/achat, ou le compte n'existe pas.
     */
    private function validateAndResolveCompte(int $prestationId, ?string $tag, ?string $type): int
    {
        $prestation = \Asnec\Referentiels\App\Models\Prestation::with('categoriePrestation')->find($prestationId);
        if (!$prestation) {
            throw ValidationException::withMessages([
                'prestation_id' => ["La prestation #{$prestationId} n'existe pas."],
            ]);
        }
        if (!$prestation->categoriePrestation) {
            throw ValidationException::withMessages([
                'prestation_id' => ["La prestation « " . ($prestation->name ?? "ID {$prestationId}") . " » n'a pas de catégorie de prestation. Veuillez en attribuer une."],
            ]);
        }
        $categorie = $prestation->categoriePrestation;
        $isClient = ($tag === 'client') || ($type === 'proforma');
        $compteId = $isClient
            ? ($categorie->compte_plan_comptable_vente_id ? (int) $categorie->compte_plan_comptable_vente_id : null)
            : ($categorie->compte_plan_comptable_achat_id ? (int) $categorie->compte_plan_comptable_achat_id : null);

        if ($compteId === null) {
            $libelleCompte = $isClient ? 'compte plan comptable vente' : 'compte plan comptable achat';
            throw ValidationException::withMessages([
                'prestation_id' => ["La catégorie « {$categorie->name} » de la prestation « " . ($prestation->name ?? "ID {$prestationId}") . " » n'a pas de {$libelleCompte} renseigné. Veuillez le configurer."],
            ]);
        }

        $compte = PlanComptableInstance::find($compteId);
        if (!$compte) {
            throw ValidationException::withMessages([
                'prestation_id' => ["Le compte comptable (ID {$compteId}) de la catégorie « {$categorie->name} » n'existe pas ou a été supprimé."],
            ]);
        }

        return $compteId;
    }

    /**
     * Résout le compte comptable à partir de la catégorie de la prestation.
     * Pour client / proforma : compte_plan_comptable_vente_id.
     * Pour fournisseur : compte_plan_comptable_achat_id.
     */
    private function resolveCompteFromCategorie(int $prestationId, ?string $tag, ?string $type): ?int
    {
        $prestation = \Asnec\Referentiels\App\Models\Prestation::with('categoriePrestation')->find($prestationId);
        if (!$prestation?->categoriePrestation) {
            return null;
        }
        $categorie = $prestation->categoriePrestation;
        $isClient = ($tag === 'client') || ($type === 'proforma');
        if ($isClient) {
            return $categorie->compte_plan_comptable_vente_id ? (int) $categorie->compte_plan_comptable_vente_id : null;
        }
        return $categorie->compte_plan_comptable_achat_id ? (int) $categorie->compte_plan_comptable_achat_id : null;
    }
}
