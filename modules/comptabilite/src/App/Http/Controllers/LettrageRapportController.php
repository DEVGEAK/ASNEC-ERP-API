<?php

namespace Asnec\Comptabilite\App\Http\Controllers;

use App\Http\Controllers\ApiResponse;
use Asnec\Comptabilite\App\Models\Lettrage;
use Asnec\Comptabilite\App\Models\EcritureComptable;
use Illuminate\Http\Request;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Exception;

class LettrageRapportController extends ApiResponse
{
    /**
     * Statistiques de lettrage
     * 
     * GET /api/v1/comptabilite/lettrage/rapports/statistiques
     */
    public function statistiques(Request $request): JsonResponse
    {
        try {
            $filters = $request->only([
                'date_debut',
                'date_fin',
                'tiers_id',
                'compte_comptable_id',
                'statut',
                'type'
            ]);
            
            $query = Lettrage::query();
            
            // Appliquer les filtres
            if (isset($filters['date_debut'])) {
                $query->where('date_lettrage', '>=', $filters['date_debut']);
            }
            
            if (isset($filters['date_fin'])) {
                $query->where('date_lettrage', '<=', $filters['date_fin']);
            }
            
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
            
            // Statistiques globales
            $totalLettrages = $query->count();
            $totalMontant = $query->sum('montant_total');
            
            // Par statut
            $parStatut = $query->clone()
                ->select('statut', DB::raw('COUNT(*) as count'), DB::raw('SUM(montant_total) as montant'))
                ->groupBy('statut')
                ->get()
                ->keyBy('statut');
            
            // Par type
            $parType = $query->clone()
                ->select('type', DB::raw('COUNT(*) as count'), DB::raw('SUM(montant_total) as montant'))
                ->groupBy('type')
                ->get()
                ->keyBy('type');
            
            // Écritures non lettrées
            $ecrituresQuery = EcritureComptable::where('statut', 'validee')
                ->whereIn('statut_lettrage', ['non_lettre', 'partiel'])
                ->where('montant_non_lettre', '>', 0);
            
            if (isset($filters['tiers_id'])) {
                $ecrituresQuery->where('tiers_id', $filters['tiers_id']);
            }
            
            $totalEcrituresNonLettrees = $ecrituresQuery->count();
            $montantNonLettre = $ecrituresQuery->sum('montant_non_lettre');
            
            $data = [
                'lettrages' => [
                    'total' => $totalLettrages,
                    'montant_total' => (float)$totalMontant,
                    'par_statut' => $parStatut->map(function($item) {
                        return [
                            'count' => $item->count,
                            'montant' => (float)$item->montant
                        ];
                    }),
                    'par_type' => $parType->map(function($item) {
                        return [
                            'count' => $item->count,
                            'montant' => (float)$item->montant
                        ];
                    }),
                ],
                'ecritures_non_lettrees' => [
                    'total' => $totalEcrituresNonLettrees,
                    'montant_total' => (float)$montantNonLettre
                ]
            ];
            
            return $this->sendSuccessResponse("Statistiques de lettrage", $data);
            
        } catch (Exception $e) {
            return $this->sendExceptionResponse($e);
        }
    }
    
    /**
     * Liste des lettrages par tiers
     * 
     * GET /api/v1/comptabilite/lettrage/rapports/par-tiers
     */
    public function parTiers(Request $request): JsonResponse
    {
        try {
            $filters = $request->only([
                'date_debut',
                'date_fin',
                'statut'
            ]);
            
            $query = DB::table('lettrages')
                ->join('tiers', 'lettrages.tiers_id', '=', 'tiers.id')
                ->select(
                    'tiers.id as tiers_id',
                    'tiers.raison_sociale',
                    'tiers.nom',
                    'tiers.prenom',
                    'tiers.type as type_tiers',
                    DB::raw('COUNT(lettrages.id) as nombre_lettrages'),
                    DB::raw('SUM(lettrages.montant_total) as montant_total')
                )
                ->groupBy('tiers.id', 'tiers.raison_sociale', 'tiers.nom', 'tiers.prenom', 'tiers.type');
            
            if (isset($filters['date_debut'])) {
                $query->where('lettrages.date_lettrage', '>=', $filters['date_debut']);
            }
            
            if (isset($filters['date_fin'])) {
                $query->where('lettrages.date_lettrage', '<=', $filters['date_fin']);
            }
            
            if (isset($filters['statut'])) {
                $query->where('lettrages.statut', $filters['statut']);
            }
            
            $resultats = $query->orderBy('montant_total', 'desc')->get();
            
            $data = $resultats->map(function($item) {
                return [
                    'tiers_id' => $item->tiers_id,
                    'raison_sociale' => $item->raison_sociale,
                    'nom' => $item->nom,
                    'prenom' => $item->prenom,
                    'type_tiers' => $item->type_tiers,
                    'nombre_lettrages' => $item->nombre_lettrages,
                    'montant_total' => (float)$item->montant_total
                ];
            });
            
            return $this->sendSuccessResponse("Lettrages par tiers", $data);
            
        } catch (Exception $e) {
            return $this->sendExceptionResponse($e);
        }
    }
    
    /**
     * Liste des lettrages par compte comptable
     * 
     * GET /api/v1/comptabilite/lettrage/rapports/par-compte
     */
    public function parCompte(Request $request): JsonResponse
    {
        try {
            $filters = $request->only([
                'date_debut',
                'date_fin',
                'statut'
            ]);
            
            $query = DB::table('lettrages')
                ->join('plan_comptable', 'lettrages.compte_comptable_id', '=', 'plan_comptable.id')
                ->select(
                    'plan_comptable.id as compte_id',
                    'plan_comptable.code as compte_code',
                    'plan_comptable.libelle as compte_libelle',
                    DB::raw('COUNT(lettrages.id) as nombre_lettrages'),
                    DB::raw('SUM(lettrages.montant_total) as montant_total')
                )
                ->groupBy('plan_comptable.id', 'plan_comptable.code', 'plan_comptable.libelle');
            
            if (isset($filters['date_debut'])) {
                $query->where('lettrages.date_lettrage', '>=', $filters['date_debut']);
            }
            
            if (isset($filters['date_fin'])) {
                $query->where('lettrages.date_lettrage', '<=', $filters['date_fin']);
            }
            
            if (isset($filters['statut'])) {
                $query->where('lettrages.statut', $filters['statut']);
            }
            
            $resultats = $query->orderBy('montant_total', 'desc')->get();
            
            $data = $resultats->map(function($item) {
                return [
                    'compte_id' => $item->compte_id,
                    'compte_code' => $item->compte_code,
                    'compte_libelle' => $item->compte_libelle,
                    'nombre_lettrages' => $item->nombre_lettrages,
                    'montant_total' => (float)$item->montant_total
                ];
            });
            
            return $this->sendSuccessResponse("Lettrages par compte comptable", $data);
            
        } catch (Exception $e) {
            return $this->sendExceptionResponse($e);
        }
    }
    
    /**
     * Écritures non lettrées par période
     * 
     * GET /api/v1/comptabilite/lettrage/rapports/ecritures-non-lettrees
     */
    public function ecrituresNonLettrees(Request $request): JsonResponse
    {
        try {
            $filters = $request->only([
                'date_debut',
                'date_fin',
                'tiers_id',
                'compte_comptable_id'
            ]);
            
            $query = EcritureComptable::where('statut', 'validee')
                ->whereIn('statut_lettrage', ['non_lettre', 'partiel'])
                ->where('montant_non_lettre', '>', 0)
                ->with(['tiers', 'journal']);
            
            if (isset($filters['date_debut'])) {
                $query->where('date_comptable', '>=', $filters['date_debut']);
            }
            
            if (isset($filters['date_fin'])) {
                $query->where('date_comptable', '<=', $filters['date_fin']);
            }
            
            if (isset($filters['tiers_id'])) {
                $query->where('tiers_id', $filters['tiers_id']);
            }
            
            // Filtrer par compte via les lignes d'écriture
            if (isset($filters['compte_comptable_id'])) {
                $ecrituresIds = DB::table('lignes_ecritures_comptables')
                    ->where('compte_id', $filters['compte_comptable_id'])
                    ->pluck('ecriture_comptable_id')
                    ->toArray();
                
                $query->whereIn('id', $ecrituresIds);
            }
            
            $perPage = $request->input('per_page', 50);
            $page = $request->input('page', 1);
            
            $ecritures = $query->orderBy('date_comptable', 'asc')->paginate($perPage, ['*'], 'page', $page);
            
            return $this->sendSuccessResponse("Écritures non lettrées", [
                'data' => $ecritures->items(),
                'meta' => [
                    'current_page' => $ecritures->currentPage(),
                    'last_page' => $ecritures->lastPage(),
                    'per_page' => $ecritures->perPage(),
                    'total' => $ecritures->total(),
                ]
            ]);
            
        } catch (Exception $e) {
            return $this->sendExceptionResponse($e);
        }
    }
}
