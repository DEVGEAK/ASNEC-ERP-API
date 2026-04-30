<?php

namespace Asnec\Comptabilite\App\Http\Controllers;

use App\Http\Controllers\ApiResponse;
use App\Traits\AuthUserTrait;
use Asnec\Comptabilite\App\Models\Immobilisation;
use Asnec\Comptabilite\App\Services\AmortissementService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;

class ImmobilisationController extends ApiResponse
{
    use AuthUserTrait;

    public function __construct(
        protected AmortissementService $amortissementService
    ) {}

    public function index(Request $request): JsonResponse
    {
        $query = Immobilisation::with(['compteImmobilisation', 'compteAmortissement', 'compteCharge', 'journal']);

        if ($request->has('entreprise_id')) {
            $query->where('entreprise_id', $request->entreprise_id);
        }
        if ($request->has('statut')) {
            $query->where('statut', $request->statut);
        }
        if ($request->has('categorie')) {
            $query->where('categorie', $request->categorie);
        }
        if ($request->has('search')) {
            $q = $request->search;
            $query->where(fn($qb) => $qb->where('libelle', 'like', "%{$q}%")->orWhere('reference', 'like', "%{$q}%"));
        }

        return $this->sendSuccessResponse('Immobilisations récupérées.', $query->orderBy('date_acquisition', 'desc')->get());
    }

    public function show(int $id): JsonResponse
    {
        $immo = Immobilisation::with(['compteImmobilisation', 'compteAmortissement', 'compteCharge', 'journal', 'amortissements'])->findOrFail($id);
        return $this->sendSuccessResponse('Immobilisation récupérée.', $immo);
    }

    public function store(Request $request): JsonResponse
    {
        $validator = Validator::make($request->all(), [
            'entreprise_id'         => 'required|integer|exists:entreprises,id',
            'libelle'               => 'required|string|max:255',
            'reference'             => 'nullable|string|max:100',
            'description'           => 'nullable|string',
            'categorie'             => 'required|in:terrain,batiment,materiel_bureau,materiel_informatique,vehicule,mobilier,immobilisation_incorporelle,autre',
            'date_acquisition'      => 'required|date',
            'date_mise_en_service'  => 'nullable|date',
            'valeur_brute'          => 'required|numeric|min:0',
            'taux_amortissement'    => 'nullable|numeric|min:0|max:100',
            'duree_amortissement_ans' => 'nullable|integer|min:0',
            'methode_amortissement' => 'nullable|in:lineaire,degressif',
            'compte_immobilisation_id' => 'nullable|integer|exists:plan_comptable_instances,id',
            'compte_amortissement_id'  => 'nullable|integer|exists:plan_comptable_instances,id',
            'compte_charge_id'         => 'nullable|integer|exists:plan_comptable_instances,id',
            'journal_id'            => 'nullable|integer|exists:journaux_comptables,id',
            'exercice_id'           => 'nullable|integer|exists:exercices_comptables,id',
        ]);

        if ($validator->fails()) {
            return $this->sendErrorResponse('Données invalides.', $validator->errors(), 422);
        }

        try {
            $data = $validator->validated();
            $data['created_by'] = $this->getAuthenticatedUserId();
            $data['valeur_residuelle'] = $data['valeur_brute'];

            $immo = Immobilisation::create($data);

            return $this->sendSuccessResponse('Immobilisation créée.', $immo->load(['compteImmobilisation', 'compteAmortissement']));
        } catch (\Exception $e) {
            return $this->sendErrorResponse($e->getMessage());
        }
    }

    public function update(Request $request, int $id): JsonResponse
    {
        $immo = Immobilisation::findOrFail($id);

        $validator = Validator::make($request->all(), [
            'libelle'               => 'sometimes|required|string|max:255',
            'reference'             => 'nullable|string|max:100',
            'description'           => 'nullable|string',
            'categorie'             => 'sometimes|required|in:terrain,batiment,materiel_bureau,materiel_informatique,vehicule,mobilier,immobilisation_incorporelle,autre',
            'date_acquisition'      => 'sometimes|required|date',
            'date_mise_en_service'  => 'nullable|date',
            'valeur_brute'          => 'sometimes|required|numeric|min:0',
            'taux_amortissement'    => 'nullable|numeric|min:0|max:100',
            'duree_amortissement_ans' => 'nullable|integer|min:0',
            'methode_amortissement' => 'nullable|in:lineaire,degressif',
            'compte_immobilisation_id' => 'nullable|integer|exists:plan_comptable_instances,id',
            'compte_amortissement_id'  => 'nullable|integer|exists:plan_comptable_instances,id',
            'compte_charge_id'         => 'nullable|integer|exists:plan_comptable_instances,id',
            'journal_id'            => 'nullable|integer|exists:journaux_comptables,id',
            'statut'                => 'nullable|in:actif,cede,mis_au_rebut',
        ]);

        if ($validator->fails()) {
            return $this->sendErrorResponse('Données invalides.', $validator->errors(), 422);
        }

        try {
            $immo->update($validator->validated());
            return $this->sendSuccessResponse('Immobilisation mise à jour.', $immo->fresh(['compteImmobilisation', 'compteAmortissement']));
        } catch (\Exception $e) {
            return $this->sendErrorResponse($e->getMessage());
        }
    }

    public function destroy(int $id): JsonResponse
    {
        $immo = Immobilisation::findOrFail($id);
        if ($immo->amortissements()->where('statut', 'valide')->exists()) {
            return $this->sendErrorResponse("Impossible de supprimer une immobilisation avec des amortissements validés.");
        }
        $immo->delete();
        return $this->sendSuccessResponse('Immobilisation supprimée.');
    }

    /**
     * GET /immobilisations/{id}/plan-amortissement
     */
    public function planAmortissement(int $id): JsonResponse
    {
        $immo = Immobilisation::with('amortissements')->findOrFail($id);
        $plan = $this->amortissementService->calculerPlan($immo);

        // Enrichir le plan avec les dotations déjà générées
        $dotationsGenerees = $immo->amortissements->keyBy('annee');
        foreach ($plan as &$ligne) {
            $ligne['ecriture_id'] = $dotationsGenerees[$ligne['annee']]?->ecriture_comptable_id ?? null;
            $ligne['statut'] = $dotationsGenerees[$ligne['annee']]?->statut ?? null;
            $ligne['amortissement_id'] = $dotationsGenerees[$ligne['annee']]?->id ?? null;
        }

        return $this->sendSuccessResponse('Plan d\'amortissement calculé.', [
            'immobilisation' => $immo,
            'plan'           => $plan,
        ]);
    }

    /**
     * POST /immobilisations/{id}/generer-dotation
     */
    public function genererDotation(Request $request, int $id): JsonResponse
    {
        $validator = Validator::make($request->all(), [
            'annee'       => 'required|integer|min:2000|max:2100',
            'exercice_id' => 'nullable|integer|exists:exercices_comptables,id',
            'journal_id'  => 'nullable|integer|exists:journaux_comptables,id',
        ]);

        if ($validator->fails()) {
            return $this->sendErrorResponse('Données invalides.', $validator->errors(), 422);
        }

        try {
            $immo = Immobilisation::findOrFail($id);
            $amortissement = $this->amortissementService->genererEcritureAmortissement(
                $immo,
                (int) $request->annee,
                $request->exercice_id,
                $request->journal_id
            );
            return $this->sendSuccessResponse('Dotation aux amortissements générée.', $amortissement->load('ecritureComptable'));
        } catch (\Exception $e) {
            return $this->sendErrorResponse($e->getMessage());
        }
    }
}
