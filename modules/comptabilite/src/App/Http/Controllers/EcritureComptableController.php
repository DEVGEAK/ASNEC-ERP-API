<?php

namespace Asnec\Comptabilite\App\Http\Controllers;

use App\Http\Controllers\ApiResponse;
use Asnec\Comptabilite\App\Models\EcritureComptable;
use Illuminate\Http\Request;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\DB;
use Exception;

class EcritureComptableController extends ApiResponse
{
    /**
     * Liste paginée des écritures comptables avec filtres
     * 
     * GET /api/v1/comptabilite/pieces-comptables
     */
    public function index(Request $request): JsonResponse
    {
        try {
            $filters = [
                'date_debut' => $request->input('date_debut'),
                'date_fin' => $request->input('date_fin'),
                'journal_id' => $request->input('journal_id'),
                'tiers_id' => $request->input('tiers_id'),
                'statut_lettrage' => $request->input('statut_lettrage'),
                'search' => $request->input('search'),
                'per_page' => $request->input('per_page', 50),
                'page' => $request->input('page', 1),
                'sort_by' => $request->input('sort_by', 'date_comptable'),
                'sort_order' => $request->input('sort_order', 'desc'),
            ];

            $query = EcritureComptable::with(['journal', 'tiers', 'facture']);

            // Filtre par période
            if ($filters['date_debut']) {
                $query->where('date_comptable', '>=', $filters['date_debut']);
            }
            if ($filters['date_fin']) {
                $query->where('date_comptable', '<=', $filters['date_fin']);
            }

            // Filtre par journal
            if ($filters['journal_id']) {
                $query->where('journal_id', $filters['journal_id']);
            }

            // Filtre par tiers
            if ($filters['tiers_id']) {
                $query->where('tiers_id', $filters['tiers_id']);
            }

            // Filtre par statut lettrage
            if ($filters['statut_lettrage']) {
                $query->where('statut_lettrage', $filters['statut_lettrage']);
            }

            // Recherche textuelle
            if ($filters['search']) {
                $search = $filters['search'];
                $query->where(function($q) use ($search) {
                    $q->where('identifiant', 'LIKE', "%{$search}%")
                      ->orWhere('numero', 'LIKE', "%{$search}%")
                      ->orWhere('numero_piece', 'LIKE', "%{$search}%")
                      ->orWhere('libelle', 'LIKE', "%{$search}%")
                      ->orWhereHas('tiers', function($q) use ($search) {
                          $q->where('raison_sociale', 'LIKE', "%{$search}%")
                            ->orWhere('nom', 'LIKE', "%{$search}%");
                      })
                      ->orWhereHas('journal', function($q) use ($search) {
                          $q->where('code', 'LIKE', "%{$search}%")
                            ->orWhere('libelle', 'LIKE', "%{$search}%");
                      });
                });
            }

            // Tri
            $sortBy = $filters['sort_by'] ?? 'date_comptable';
            $sortOrder = $filters['sort_order'] ?? 'desc';
            $query->orderBy($sortBy, $sortOrder);

            // Pagination
            $ecritures = $query->paginate($filters['per_page']);

            return $this->sendSuccessResponse("Écritures comptables récupérées", $ecritures);

        } catch (Exception $e) {
            return $this->sendExceptionResponse($e);
        }
    }

    /**
     * Détails d'une écriture comptable
     * 
     * GET /api/v1/comptabilite/pieces-comptables/{id}
     */
    public function show(int $id): JsonResponse
    {
        try {
            $ecriture = EcritureComptable::with(['journal', 'tiers', 'facture', 'lignes.compte'])
                ->find($id);

            if (!$ecriture) {
                return $this->sendErrorResponse("Écriture comptable introuvable", [], 404);
            }

            return $this->sendSuccessResponse("Écriture comptable récupérée", $ecriture);

        } catch (Exception $e) {
            return $this->sendExceptionResponse($e);
        }
    }
}
