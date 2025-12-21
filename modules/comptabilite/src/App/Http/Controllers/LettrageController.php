<?php

namespace Asnec\Comptabilite\App\Http\Controllers;

use App\Http\Controllers\ApiResponse;
use Asnec\Comptabilite\App\Interfaces\ILettrageService;
use Illuminate\Http\Request;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\Validator;
use Exception;

class LettrageController extends ApiResponse
{
    protected ILettrageService $lettrageService;

    public function __construct(ILettrageService $lettrageService)
    {
        $this->lettrageService = $lettrageService;
    }

    /**
     * Effectuer un lettrage automatique
     * 
     * POST /api/v1/comptabilite/lettrage/automatique
     */
    public function lettrerAutomatiquement(Request $request): JsonResponse
    {
        $validator = Validator::make($request->all(), [
            'tiers_id' => 'required|integer|exists:tiers,id',
            'compte_comptable_id' => 'required|integer|exists:plan_comptable,id',
        ], [
            'tiers_id.required' => 'Le tiers_id est obligatoire',
            'tiers_id.exists' => 'Le tiers spécifié n\'existe pas',
            'compte_comptable_id.required' => 'Le compte_comptable_id est obligatoire',
            'compte_comptable_id.exists' => 'Le compte comptable spécifié n\'existe pas',
        ]);

        if ($validator->fails()) {
            return $this->sendErrorResponse("Données de validation échouées", $validator->errors(), 422);
        }

        try {
            $resultat = $this->lettrageService->lettrerAutomatiquement(
                $request->input('tiers_id'),
                $request->input('compte_comptable_id')
            );

            if ($resultat['success']) {
                return $this->sendSuccessResponse($resultat['message'], $resultat);
            } else {
                return $this->sendErrorResponse($resultat['message'], $resultat, 400);
            }

        } catch (Exception $e) {
            return $this->sendExceptionResponse($e);
        }
    }
    
    /**
     * Effectuer un lettrage manuel
     * 
     * POST /api/v1/comptabilite/lettrage/manuel
     */
    public function lettrerManuellement(Request $request): JsonResponse
    {
        $validator = Validator::make($request->all(), [
            'tiers_id' => 'required|integer|exists:tiers,id',
            'compte_comptable_id' => 'required|integer|exists:plan_comptable,id',
            'ecritures_ids' => 'required|array|min:2', // Au moins 2 écritures (1 débit + 1 crédit)
            'ecritures_ids.*' => 'required|integer|exists:ecritures_comptables,id',
        ], [
            'tiers_id.required' => 'Le tiers_id est obligatoire',
            'tiers_id.exists' => 'Le tiers spécifié n\'existe pas',
            'compte_comptable_id.required' => 'Le compte_comptable_id est obligatoire',
            'compte_comptable_id.exists' => 'Le compte comptable spécifié n\'existe pas',
            'ecritures_ids.required' => 'La liste des écritures est obligatoire',
            'ecritures_ids.array' => 'La liste des écritures doit être un tableau',
            'ecritures_ids.min' => 'Au moins 2 écritures sont requises pour un lettrage',
            'ecritures_ids.*.required' => 'Chaque ID d\'écriture est obligatoire',
            'ecritures_ids.*.integer' => 'Chaque ID d\'écriture doit être un entier',
            'ecritures_ids.*.exists' => 'Une ou plusieurs écritures n\'existent pas',
        ]);

        if ($validator->fails()) {
            return $this->sendErrorResponse("Données de validation échouées", $validator->errors(), 422);
        }

        try {
            $resultat = $this->lettrageService->lettrerManuellement(
                $request->input('tiers_id'),
                $request->input('compte_comptable_id'),
                $request->input('ecritures_ids')
            );

            if ($resultat['success']) {
                return $this->sendSuccessResponse($resultat['message'], $resultat);
            } else {
                return $this->sendErrorResponse($resultat['message'], $resultat, 400);
            }

        } catch (Exception $e) {
            return $this->sendExceptionResponse($e);
        }
    }
    
    /**
     * Valider un lettrage
     * 
     * POST /api/v1/comptabilite/lettrage/{id}/valider
     */
    public function valider(int $id): JsonResponse
    {
        try {
            $resultat = $this->lettrageService->valider($id);
            
            if ($resultat['success']) {
                return $this->sendSuccessResponse($resultat['message'], $resultat);
            } else {
                return $this->sendErrorResponse($resultat['message'], $resultat, 400);
            }
            
        } catch (Exception $e) {
            return $this->sendExceptionResponse($e);
        }
    }
    
    /**
     * Dévalider un lettrage
     * 
     * POST /api/v1/comptabilite/lettrage/{id}/devalider
     */
    public function devalider(int $id): JsonResponse
    {
        try {
            $resultat = $this->lettrageService->devalider($id);
            
            if ($resultat['success']) {
                return $this->sendSuccessResponse($resultat['message'], $resultat);
            } else {
                return $this->sendErrorResponse($resultat['message'], $resultat, 400);
            }
            
        } catch (Exception $e) {
            return $this->sendExceptionResponse($e);
        }
    }
    
    /**
     * Délettrer (annuler un lettrage)
     * 
     * POST /api/v1/comptabilite/lettrage/{id}/delettrer
     */
    public function delettrer(int $id): JsonResponse
    {
        try {
            $resultat = $this->lettrageService->delettrer($id);
            
            if ($resultat['success']) {
                return $this->sendSuccessResponse($resultat['message'], $resultat);
            } else {
                return $this->sendErrorResponse($resultat['message'], $resultat, 400);
            }
            
        } catch (Exception $e) {
            return $this->sendExceptionResponse($e);
        }
    }
    
    /**
     * Récupérer un lettrage avec ses détails
     * 
     * GET /api/v1/comptabilite/lettrage/{id}
     */
    public function show(int $id): JsonResponse
    {
        try {
            $lettrage = \Asnec\Comptabilite\App\Models\Lettrage::with([
                'tiers',
                'compteComptable',
                'lettrageEcritures.ecritureComptable',
                'validePar',
                'creePar'
            ])->find($id);
            
            if (!$lettrage) {
                return $this->sendErrorResponse("Lettrage introuvable", [], 404);
            }
            
            return $this->sendSuccessResponse("Lettrage trouvé", $lettrage);
            
        } catch (Exception $e) {
            return $this->sendExceptionResponse($e);
        }
    }
    
    /**
     * Liste des lettrages avec filtres
     * 
     * GET /api/v1/comptabilite/lettrage
     */
    public function index(Request $request): JsonResponse
    {
        try {
            $filters = $request->only([
                'tiers_id',
                'compte_comptable_id',
                'statut',
                'type',
                'date_debut',
                'date_fin',
                'search'
            ]);
            
            $perPage = $request->input('per_page', 50);
            $page = $request->input('page', 1);
            
            $query = \Asnec\Comptabilite\App\Models\Lettrage::with(['tiers', 'compteComptable']);
            
            // Filtres
            if (isset($filters['tiers_id'])) {
                $query->where('tiers_id', $filters['tiers_id']);
            }
            
            if (isset($filters['compte_comptable_id'])) {
                $query->where('compte_comptable_id', $filters['compte_comptable_id']);
            }
            
            if (isset($filters['statut'])) {
                $query->where('statut', $filters['statut']);
            }
            
            if (isset($filters['type'])) {
                $query->where('type', $filters['type']);
            }
            
            if (isset($filters['date_debut'])) {
                $query->where('date_lettrage', '>=', $filters['date_debut']);
            }
            
            if (isset($filters['date_fin'])) {
                $query->where('date_lettrage', '<=', $filters['date_fin']);
            }
            
            if (isset($filters['search'])) {
                $search = $filters['search'];
                $query->where(function($q) use ($search) {
                    $q->where('numero_lettre', 'LIKE', "%{$search}%")
                      ->orWhereHas('tiers', function($q) use ($search) {
                          $q->where('raison_sociale', 'LIKE', "%{$search}%")
                            ->orWhere('nom', 'LIKE', "%{$search}%")
                            ->orWhere('prenom', 'LIKE', "%{$search}%");
                      });
                });
            }
            
            // Tri
            $sortBy = $request->input('sort_by', 'date_lettrage');
            $sortOrder = $request->input('sort_order', 'desc');
            $query->orderBy($sortBy, $sortOrder);
            
            // Pagination
            $lettrages = $query->paginate($perPage, ['*'], 'page', $page);
            
            return $this->sendSuccessResponse("Liste des lettrages", [
                'data' => $lettrages->items(),
                'meta' => [
                    'current_page' => $lettrages->currentPage(),
                    'last_page' => $lettrages->lastPage(),
                    'per_page' => $lettrages->perPage(),
                    'total' => $lettrages->total(),
                ]
            ]);
            
        } catch (Exception $e) {
            return $this->sendExceptionResponse($e);
        }
    }
    
    /**
     * Export d'un lettrage (JSON pour l'instant, PDF/Excel à implémenter)
     * 
     * GET /api/v1/comptabilite/lettrage/{id}/export
     */
    public function export(int $id, Request $request): JsonResponse
    {
        try {
            $format = $request->input('format', 'json'); // json, pdf, excel
            
            $lettrage = \Asnec\Comptabilite\App\Models\Lettrage::with([
                'tiers',
                'compteComptable',
                'lettrageEcritures.ecritureComptable.journal',
                'validePar',
                'creePar',
                'entreprise'
            ])->find($id);
            
            if (!$lettrage) {
                return $this->sendErrorResponse("Lettrage introuvable", [], 404);
            }
            
            // Pour l'instant, retourner les données en JSON
            // TODO: Implémenter l'export PDF/Excel avec un package (ex: dompdf, maatwebsite/excel)
            if ($format === 'json') {
                $exportData = [
                    'lettrage' => [
                        'numero_lettre' => $lettrage->numero_lettre,
                        'date_lettrage' => $lettrage->date_lettrage,
                        'statut' => $lettrage->statut,
                        'montant_total' => $lettrage->montant_total,
                        'montant_debit' => $lettrage->montant_debit,
                        'montant_credit' => $lettrage->montant_credit,
                        'solde' => $lettrage->solde,
                    ],
                    'tiers' => [
                        'id' => $lettrage->tiers->id,
                        'raison_sociale' => $lettrage->tiers->raison_sociale,
                        'type' => $lettrage->tiers->type,
                    ],
                    'compte_comptable' => [
                        'id' => $lettrage->compteComptable->id,
                        'code' => $lettrage->compteComptable->code,
                        'libelle' => $lettrage->compteComptable->libelle,
                    ],
                    'ecritures' => $lettrage->lettrageEcritures->map(function($le) {
                        return [
                            'ecriture_id' => $le->ecriture_comptable_id,
                            'identifiant' => $le->ecritureComptable->identifiant ?? null,
                            'date_comptable' => $le->ecritureComptable->date_comptable ?? null,
                            'montant_lettre' => $le->montant_lettre,
                            'sens' => $le->sens,
                            'journal' => $le->ecritureComptable->journal->code ?? null,
                        ];
                    }),
                    'valide_par' => $lettrage->validePar ? [
                        'id' => $lettrage->validePar->id,
                        'name' => $lettrage->validePar->name ?? null,
                    ] : null,
                    'date_validation' => $lettrage->date_validation,
                ];
                
                return $this->sendSuccessResponse("Export du lettrage", $exportData);
            }
            
            // Pour PDF/Excel, retourner un message indiquant que c'est à implémenter
            return $this->sendErrorResponse("L'export au format {$format} n'est pas encore implémenté. Utilisez 'json' pour l'instant.", [], 501);
            
        } catch (Exception $e) {
            return $this->sendExceptionResponse($e);
        }
    }
}
