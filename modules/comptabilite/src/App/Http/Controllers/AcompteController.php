<?php

namespace Asnec\Comptabilite\App\Http\Controllers;

use App\Http\Controllers\ApiResponse;
use Asnec\Comptabilite\App\Interfaces\IAcompteService;
use Illuminate\Http\Request;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\Validator;
use Exception;

class AcompteController extends ApiResponse
{
    protected IAcompteService $acompteService;

    public function __construct(IAcompteService $acompteService)
    {
        $this->acompteService = $acompteService;
    }

    /**
     * Enregistrer un acompte CLIENT
     * 
     * POST /api/v1/comptabilite/acomptes/client
     */
    public function enregistrerAcompteClient(Request $request): JsonResponse
    {
        $validator = Validator::make($request->all(), [
            'entreprise_id' => 'required|integer|exists:entreprises,id',
            'tiers_id' => 'required|integer|exists:tiers,id',
            'facture_id' => 'nullable|integer|exists:factures,id',
            'type_montant' => 'nullable|in:fixe,pourcentage',
            'montant' => 'required_if:type_montant,fixe|nullable|numeric|min:0.01',
            'pourcentage' => 'required_if:type_montant,pourcentage|nullable|numeric|min:0.01|max:100',
            'montant_reference' => 'required_if:type_montant,pourcentage|nullable|numeric|min:0.01',
            'date_paiement' => 'required|date',
            'moyen_paiement_id' => 'required|integer|exists:moyen_paiement,id',
            'journal_id' => 'nullable|integer|exists:journaux_comptables,id',
            'type_paiement' => 'nullable|in:acompte,avance',
            'reference_externe' => 'nullable|string|max:255',
            'notes' => 'nullable|string',
            'mode' => 'nullable|string',
        ]);

        if ($validator->fails()) {
            return $this->sendErrorResponse("Données de validation échouées", $validator->errors(), 422);
        }

        try {
            $data = $request->all();
            $data['type_paiement'] = $data['type_paiement'] ?? 'acompte';
            
            $resultat = $this->acompteService->enregistrerAcompteClient($data);

            if ($resultat['success']) {
                return $this->sendSuccessResponse($resultat['message'], $resultat);
            } else {
                return $this->sendErrorResponse($resultat['message'], [], 400);
            }

        } catch (Exception $e) {
            return $this->sendExceptionResponse($e);
        }
    }

    /**
     * Enregistrer un acompte FOURNISSEUR
     * 
     * POST /api/v1/comptabilite/acomptes/fournisseur
     */
    public function enregistrerAcompteFournisseur(Request $request): JsonResponse
    {
        $validator = Validator::make($request->all(), [
            'entreprise_id' => 'required|integer|exists:entreprises,id',
            'tiers_id' => 'required|integer|exists:tiers,id',
            'facture_id' => 'nullable|integer|exists:factures,id',
            'type_montant' => 'nullable|in:fixe,pourcentage',
            'montant' => 'required_if:type_montant,fixe|nullable|numeric|min:0.01',
            'pourcentage' => 'required_if:type_montant,pourcentage|nullable|numeric|min:0.01|max:100',
            'montant_reference' => 'required_if:type_montant,pourcentage|nullable|numeric|min:0.01',
            'date_paiement' => 'required|date',
            'moyen_paiement_id' => 'required|integer|exists:moyen_paiement,id',
            'journal_id' => 'nullable|integer|exists:journaux_comptables,id',
            'type_paiement' => 'nullable|in:acompte,avance',
            'reference_externe' => 'nullable|string|max:255',
            'notes' => 'nullable|string',
            'mode' => 'nullable|string',
        ]);

        if ($validator->fails()) {
            return $this->sendErrorResponse("Données de validation échouées", $validator->errors(), 422);
        }

        try {
            $data = $request->all();
            $data['type_paiement'] = $data['type_paiement'] ?? 'acompte';
            
            $resultat = $this->acompteService->enregistrerAcompteFournisseur($data);

            if ($resultat['success']) {
                return $this->sendSuccessResponse($resultat['message'], $resultat);
            } else {
                return $this->sendErrorResponse($resultat['message'], [], 400);
            }

        } catch (Exception $e) {
            return $this->sendExceptionResponse($e);
        }
    }

    /**
     * Imputer un acompte sur une facture
     * 
     * POST /api/v1/comptabilite/acomptes/imputer
     */
    public function imputerAcompte(Request $request): JsonResponse
    {
        $validator = Validator::make($request->all(), [
            'acompte_id' => 'required|integer|exists:paiements,id',
            'facture_id' => 'required|integer|exists:factures,id',
            'montant_a_imputer' => 'nullable|numeric|min:0.01',
        ]);

        if ($validator->fails()) {
            return $this->sendErrorResponse("Données de validation échouées", $validator->errors(), 422);
        }

        try {
            $resultat = $this->acompteService->imputerAcompte(
                $request->input('acompte_id'),
                $request->input('facture_id'),
                $request->input('montant_a_imputer')
            );

            if ($resultat['success']) {
                return $this->sendSuccessResponse($resultat['message'], $resultat);
            } else {
                return $this->sendErrorResponse($resultat['message'], [], 400);
            }

        } catch (Exception $e) {
            return $this->sendExceptionResponse($e);
        }
    }

    /**
     * Annuler une imputation
     * 
     * POST /api/v1/comptabilite/acomptes/imputations/{id}/annuler
     */
    public function annulerImputation(int $id): JsonResponse
    {
        try {
            $resultat = $this->acompteService->annulerImputation($id);

            if ($resultat['success']) {
                return $this->sendSuccessResponse($resultat['message'], $resultat);
            } else {
                return $this->sendErrorResponse($resultat['message'], [], 400);
            }

        } catch (Exception $e) {
            return $this->sendExceptionResponse($e);
        }
    }

    /**
     * Liste paginée des acomptes avec filtres
     * 
     * GET /api/v1/comptabilite/acomptes?type=client|fournisseur&tiers_id=1&statut=disponible&page=1&per_page=50
     */
    public function index(Request $request): JsonResponse
    {
        try {
            $filters = [
                'type'          => $request->input('type'),
                'tiers_id'      => $request->input('tiers_id'),
                'statut'        => $request->input('statut'),
                'origine'       => $request->input('origine'),
                'type_paiement' => $request->input('type_paiement'),
                'search'        => $request->input('search'),
                'per_page'      => $request->input('per_page', 50),
                'page'          => $request->input('page', 1),
            ];

            $allowedTypePaiement = $filters['type_paiement']
                ? [$filters['type_paiement']]
                : ['acompte', 'avance'];

            $query = \Asnec\Comptabilite\App\Models\Paiement::with(['tiers', 'facture', 'acompteImputations.facture'])
                ->whereIn('type_paiement', $allowedTypePaiement);

            // Filtrer par type (client/fournisseur)
            if ($filters['type']) {
                $query->where('type', $filters['type'] === 'client' ? 'entrant' : 'sortant');
            }
            
            // Filtrer par origine
            if ($filters['origine']) {
                if ($filters['origine'] === 'facture') {
                    $query->whereNotNull('facture_id');
                } elseif ($filters['origine'] === 'autonome') {
                    $query->whereNull('facture_id');
                }
            }

            // Filtrer par tiers
            if ($filters['tiers_id']) {
                $query->where('tiers_id', $filters['tiers_id']);
            }

            // Filtrer par statut
            if ($filters['statut']) {
                if ($filters['statut'] === 'disponible') {
                    $query->where('montant_restant', '>', 0.01)
                          ->where('montant_impute', '=', 0);
                } elseif ($filters['statut'] === 'impute_totalement') {
                    $query->where('montant_restant', '<=', 0.01);
                } elseif ($filters['statut'] === 'impute_partiellement') {
                    $query->where('montant_restant', '>', 0.01)
                          ->where('montant_impute', '>', 0);
                }
            }

            // Recherche
            if ($filters['search']) {
                $search = $filters['search'];
                $query->where(function($q) use ($search) {
                    $q->where('ref', 'like', "%{$search}%")
                      ->orWhereHas('tiers', function($q) use ($search) {
                          $q->where('raison_sociale', 'like', "%{$search}%");
                      });
                });
            }

            $acomptes = $query->orderBy('date_paiement', 'desc')
                ->paginate($filters['per_page']);

            return $this->sendSuccessResponse("Acomptes récupérés", $acomptes);

        } catch (Exception $e) {
            return $this->sendExceptionResponse($e);
        }
    }

    /**
     * Détails d'un acompte
     * 
     * GET /api/v1/comptabilite/acomptes/{id}
     */
    public function show(int $id): JsonResponse
    {
        try {
            $acompte = \Asnec\Comptabilite\App\Models\Paiement::with(['tiers', 'facture', 'acompteImputations.facture'])
                ->whereIn('type_paiement', ['acompte', 'avance'])
                ->find($id);

            if (!$acompte) {
                return $this->sendErrorResponse("Acompte introuvable", [], 404);
            }

            return $this->sendSuccessResponse("Acompte récupéré", $acompte);

        } catch (Exception $e) {
            return $this->sendExceptionResponse($e);
        }
    }

    /**
     * Liste des acomptes disponibles pour un tiers
     * 
     * GET /api/v1/comptabilite/acomptes/disponibles/{tiersId}?type=client|fournisseur
     */
    public function getAcomptesDisponibles(int $tiersId, Request $request): JsonResponse
    {
        try {
            $type = $request->input('type', 'client');
            
            if (!in_array($type, ['client', 'fournisseur'])) {
                return $this->sendErrorResponse("Type invalide. Doit être 'client' ou 'fournisseur'", [], 400);
            }

            $acomptes = $this->acompteService->getAcomptesDisponibles($tiersId, $type);

            return $this->sendSuccessResponse("Acomptes disponibles", $acomptes);

        } catch (Exception $e) {
            return $this->sendExceptionResponse($e);
        }
    }

    /**
     * Historique des imputations d'un acompte
     * 
     * GET /api/v1/comptabilite/acomptes/{id}/historique
     */
    public function getHistoriqueImputations(int $id): JsonResponse
    {
        try {
            $historique = $this->acompteService->getHistoriqueImputations($id);

            return $this->sendSuccessResponse("Historique des imputations", $historique);

        } catch (Exception $e) {
            return $this->sendExceptionResponse($e);
        }
    }

    /**
     * Enregistrer une avance et l'imputer immédiatement sur une facture.
     * Génère : D521/C419 (réception) + D419/C411 (imputation)
     *
     * POST /api/v1/comptabilite/acomptes/payer-facture
     */
    public function payerFactureParAcompte(Request $request): JsonResponse
    {
        $validator = Validator::make($request->all(), [
            'facture_id'       => 'required|integer|exists:factures,id',
            'entreprise_id'    => 'required|integer|exists:entreprises,id',
            'montant'          => 'nullable|numeric|min:0.01',
            'date_paiement'    => 'required|date',
            'moyen_paiement_id'=> 'required|integer|exists:moyen_paiement,id',
            'notes'            => 'nullable|string',
        ]);

        if ($validator->fails()) {
            return $this->sendErrorResponse("Données de validation échouées", $validator->errors(), 422);
        }

        try {
            $result = $this->acompteService->payerFactureParAcompte(
                (int)$request->input('facture_id'),
                $request->all()
            );

            if ($result['success']) {
                return $this->sendSuccessResponse($result['message'], $result);
            }

            return $this->sendErrorResponse($result['message'], [], 400);

        } catch (Exception $e) {
            return $this->sendExceptionResponse($e);
        }
    }
}
