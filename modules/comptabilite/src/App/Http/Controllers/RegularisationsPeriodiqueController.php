<?php

namespace Asnec\Comptabilite\App\Http\Controllers;

use App\Http\Controllers\ApiResponse;
use App\Traits\AuthUserTrait;
use Asnec\Comptabilite\App\Models\JournalComptable;
use Asnec\Comptabilite\App\Models\PlanComptableInstance;
use Asnec\Comptabilite\App\Services\RegularisationsPeriodiquesService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Validator;

/**
 * Écritures de régularisation périodique (CCA, PCA, charges à payer, produits à recevoir).
 */
class RegularisationsPeriodiqueController extends ApiResponse
{
    use AuthUserTrait;

    public function __construct(
        protected RegularisationsPeriodiquesService $service
    ) {}

    /**
     * Liste les journaux OD et comptes disponibles (données pour les formulaires).
     * GET /comptabilite/regularisations/contexte
     */
    public function contexte(Request $request): JsonResponse
    {
        try {
            $entrepriseId = (int) $request->query('entreprise_id');

            $journaux = JournalComptable::where('entreprise_id', $entrepriseId)
                ->whereIn('type_journal', ['od', 'OD'])
                ->orWhere(fn($q) => $q->where('entreprise_id', $entrepriseId)->where('code', 'OD'))
                ->get(['id', 'code', 'libelle']);

            $comptesCharge = PlanComptableInstance::where('entreprise_id', $entrepriseId)
                ->where('code', 'like', '6%')
                ->get(['id', 'code', 'libelle']);

            $comptesProduit = PlanComptableInstance::where('entreprise_id', $entrepriseId)
                ->where('code', 'like', '7%')
                ->get(['id', 'code', 'libelle']);

            return $this->sendSuccessResponse('Contexte chargé.', compact('journaux', 'comptesCharge', 'comptesProduit'));
        } catch (\Exception $e) {
            return $this->sendExceptionResponse($e);
        }
    }

    /**
     * POST /comptabilite/regularisations/cca
     */
    public function cca(Request $request): JsonResponse
    {
        return $this->generer($request, 'cca', [
            'compte_charge_id' => 'required|integer|exists:plan_comptable_instances,id',
        ]);
    }

    /**
     * POST /comptabilite/regularisations/pca
     */
    public function pca(Request $request): JsonResponse
    {
        return $this->generer($request, 'pca', [
            'compte_produit_id' => 'required|integer|exists:plan_comptable_instances,id',
        ]);
    }

    /**
     * POST /comptabilite/regularisations/charges-a-payer
     */
    public function chargesAPayer(Request $request): JsonResponse
    {
        return $this->generer($request, 'charges-a-payer', [
            'compte_charge_id' => 'required|integer|exists:plan_comptable_instances,id',
        ]);
    }

    /**
     * POST /comptabilite/regularisations/produits-a-recevoir
     */
    public function produitsARecevoir(Request $request): JsonResponse
    {
        return $this->generer($request, 'produits-a-recevoir', [
            'compte_produit_id' => 'required|integer|exists:plan_comptable_instances,id',
        ]);
    }

    // -------------------------------------------------------------------------

    private function generer(Request $request, string $type, array $extraRules): JsonResponse
    {
        $rules = array_merge([
            'entreprise_id' => 'required|integer|exists:entreprises,id',
            'montant'       => 'required|numeric|min:0.01',
            'date'          => 'required|date',
            'libelle'       => 'nullable|string|max:255',
            'journal_id'    => 'nullable|integer|exists:journaux_comptables,id',
            'numero_piece'  => 'nullable|string|max:100',
        ], $extraRules);

        $validator = Validator::make($request->all(), $rules);

        if ($validator->fails()) {
            return $this->sendErrorResponse('Données invalides.', $validator->errors(), 422);
        }

        try {
            $data = $request->all();

            $ecriture = match ($type) {
                'cca'               => $this->service->genererEcritureCCA($data),
                'pca'               => $this->service->genererEcriturePCA($data),
                'charges-a-payer'   => $this->service->genererEcritureChargeAPayer($data),
                'produits-a-recevoir' => $this->service->genererEcritureProduitARecevoir($data),
            };

            return $this->sendSuccessResponse('Écriture de régularisation générée.', $ecriture->load('lignes'));
        } catch (\Exception $e) {
            return $this->sendErrorResponse($e->getMessage());
        }
    }
}
