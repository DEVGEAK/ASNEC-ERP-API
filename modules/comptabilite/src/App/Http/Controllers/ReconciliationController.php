<?php

namespace Asnec\Comptabilite\App\Http\Controllers;

use App\Http\Controllers\ApiResponse;
use Asnec\Comptabilite\App\Models\EcritureComptable;
use Asnec\Comptabilite\App\Services\CompteTiersService;
use Asnec\Crm\App\Models\Tiers;
use Illuminate\Http\Request;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Exception;

class ReconciliationController extends ApiResponse
{
    protected CompteTiersService $compteTiersService;

    public function __construct(CompteTiersService $compteTiersService)
    {
        $this->compteTiersService = $compteTiersService;
    }

    /**
     * Récupérer les tiers avec leurs écritures non lettrées
     * 
     * GET /api/v1/comptabilite/reconciliation/tiers-avec-ecritures
     */
    public function getTiersAvecEcritures(Request $request): JsonResponse
    {
        try {
            $filters = $request->only([
                'search',
                'type',
                'sort_by',
                'sort_order'
            ]);

            $perPage = $request->input('per_page', 50);
            $page = $request->input('page', 1);

            Log::info('🟣 [RECONCILIATION CONTROLLER] getTiersAvecEcritures appelé', [
                'filters' => $filters,
                'per_page' => $perPage,
                'page' => $page
            ]);

            // Construire la requête pour les tiers
            $query = Tiers::query();

            // Filtrer par type (CLIENT, FOURNISSEUR)
            if (isset($filters['type']) && !empty($filters['type'])) {
                $query->where('type', $filters['type']);
            }

            // Recherche textuelle
            if (isset($filters['search']) && !empty($filters['search'])) {
                $search = $filters['search'];
                $query->where(function($q) use ($search) {
                    $q->where('raison_sociale', 'LIKE', "%{$search}%")
                      ->orWhere('code_tiers', 'LIKE', "%{$search}%")
                      ->orWhere('email', 'LIKE', "%{$search}%")
                      ->orWhere('telephone', 'LIKE', "%{$search}%")
                      ->orWhere('nom', 'LIKE', "%{$search}%")
                      ->orWhere('prenom', 'LIKE', "%{$search}%");
                });
            }

            // Tri
            $sortBy = $filters['sort_by'] ?? 'created_at';
            $sortOrder = $filters['sort_order'] ?? 'desc';
            $query->orderBy($sortBy, $sortOrder);

            // Paginer
            $tiers = $query->paginate($perPage, ['*'], 'page', $page);

            Log::info('🟣 [RECONCILIATION CONTROLLER] Tiers paginés récupérés', [
                'total_tiers' => $tiers->total(),
                'current_page' => $tiers->currentPage(),
                'per_page' => $tiers->perPage(),
                'count' => $tiers->count()
            ]);

            // Pour chaque tiers, récupérer ses écritures non lettrées
            $tiersAvecEcritures = $tiers->getCollection()->map(function($tiers) {
                Log::debug('🟣 [RECONCILIATION CONTROLLER] Traitement du tiers', [
                    'tiers_id' => $tiers->id,
                    'raison_sociale' => $tiers->raison_sociale
                ]);
                // Récupérer les écritures non lettrées pour ce tiers
                $ecrituresNonLettrees = EcritureComptable::where('tiers_id', $tiers->id)
                    ->where('statut', 'validee')
                    ->whereIn('statut_lettrage', ['non_lettre', 'partiel'])
                    ->where('montant_non_lettre', '>', 0)
                    ->with(['journal', 'lignes.compte'])
                    ->orderBy('date_comptable', 'ASC')
                    ->get()
                    ->map(function($ecriture) {
                        return [
                            'id' => $ecriture->id,
                            'identifiant' => $ecriture->identifiant,
                            'numero' => $ecriture->numero,
                            'date_comptable' => $ecriture->date_comptable,
                            'total_debit' => $ecriture->total_debit,
                            'total_credit' => $ecriture->total_credit,
                            'montant_lettre' => $ecriture->montant_lettre,
                            'montant_non_lettre' => $ecriture->montant_non_lettre,
                            'statut_lettrage' => $ecriture->statut_lettrage,
                            'journal' => $ecriture->journal ? [
                                'id' => $ecriture->journal->id,
                                'code' => $ecriture->journal->code,
                                'libelle' => $ecriture->journal->libelle,
                            ] : null,
                            'lignes' => $ecriture->lignes->map(function($ligne) {
                                return [
                                    'id' => $ligne->id,
                                    'compte_id' => $ligne->compte_id,
                                    'numero_compte' => $ligne->numero_compte,
                                    'debit' => $ligne->debit,
                                    'credit' => $ligne->credit,
                                    'libelle' => $ligne->libelle,
                                    'compte' => $ligne->compte ? [
                                        'id' => $ligne->compte->id,
                                        'code' => $ligne->compte->code ?? $ligne->compte->code_plan_comptable ?? '',
                                        'libelle' => $ligne->compte->libelle ?? '',
                                    ] : null,
                                ];
                            }),
                        ];
                    });

                // Ne retourner que les tiers qui ont des écritures non lettrées
                if ($ecrituresNonLettrees->isEmpty()) {
                    Log::debug('🟣 [RECONCILIATION CONTROLLER] Tiers sans écritures non lettrées', [
                        'tiers_id' => $tiers->id
                    ]);
                    return null;
                }

                Log::info('🟣 [RECONCILIATION CONTROLLER] Tiers avec écritures non lettrées trouvé', [
                    'tiers_id' => $tiers->id,
                    'ecritures_count' => $ecrituresNonLettrees->count()
                ]);

                return [
                    'id' => $tiers->id,
                    'raison_sociale' => $tiers->raison_sociale,
                    'nom' => $tiers->nom,
                    'prenom' => $tiers->prenom,
                    'email' => $tiers->email,
                    'telephone' => $tiers->telephone,
                    'type' => $tiers->type,
                    'ecritures_non_lettrees' => $ecrituresNonLettrees->toArray(),
                ];
            })->filter(); // Retirer les null (tiers sans écritures non lettrées)

            // Reconstruire la pagination avec les données filtrées
            $total = $tiersAvecEcritures->count();
            $lastPage = ceil($total / $perPage);

            $data = [
                'data' => $tiersAvecEcritures->values()->toArray(),
                'current_page' => (int)$page,
                'last_page' => $lastPage,
                'per_page' => (int)$perPage,
                'total' => $total,
                'from' => (($page - 1) * $perPage) + 1,
                'to' => min($page * $perPage, $total),
            ];

            Log::info('🟣 [RECONCILIATION CONTROLLER] Réponse finale', [
                'total_tiers_avec_ecritures' => $total,
                'tiers_returned' => count($data['data'])
            ]);

            return $this->sendSuccessResponse("Liste des tiers avec écritures non lettrées", $data);

        } catch (Exception $e) {
            return $this->sendExceptionResponse($e);
        }
    }

    /**
     * Récupérer les comptes comptables utilisés par les écritures d'un tiers
     * Avec auto-détection du compte selon le type de tiers
     * 
     * GET /api/v1/comptabilite/reconciliation/comptes-by-tiers/{tiersId}
     */
    public function getComptesByTiers(int $tiersId): JsonResponse
    {
        try {
            // Récupérer le tiers avec ses informations
            $tiers = Tiers::find($tiersId);
            if (!$tiers) {
                return $this->sendErrorResponse("Tiers introuvable", [], 404);
            }

            // Récupérer les comptes comptables distincts utilisés dans les écritures non lettrées de ce tiers
            $comptesUtilises = DB::table('lignes_ecritures_comptables')
                ->join('ecritures_comptables', 'lignes_ecritures_comptables.ecriture_comptable_id', '=', 'ecritures_comptables.id')
                ->join('plan_comptable', 'lignes_ecritures_comptables.compte_id', '=', 'plan_comptable.id')
                ->where('ecritures_comptables.tiers_id', $tiersId)
                ->where('ecritures_comptables.statut', 'validee')
                ->whereIn('ecritures_comptables.statut_lettrage', ['non_lettre', 'partiel'])
                ->where('ecritures_comptables.montant_non_lettre', '>', 0)
                ->select(
                    'plan_comptable.id',
                    'plan_comptable.code as code',
                    'plan_comptable.libelle as libelle'
                )
                ->distinct()
                ->get();

            // Auto-détection : Essayer de détecter le compte selon le type de tiers
            $compteAutoDetecte = null;
            $compteAutoDetecteId = null;

            if (in_array($tiers->type, ['CLIENT', 'PROSPECT'])) {
                // Pour un client, utiliser compte_client_id ou compte_defaut_client_id
                $compteAutoDetecteId = $tiers->compte_client_id ?? $tiers->compte_defaut_client_id;
            } elseif ($tiers->type === 'FOURNISSEUR') {
                // Pour un fournisseur, utiliser compte_fournisseur_id ou compte_defaut_fournisseur_id
                $compteAutoDetecteId = $tiers->compte_fournisseur_id ?? $tiers->compte_defaut_fournisseur_id;
            }

            // Si un compte auto-détecté existe, vérifier qu'il est dans la liste des comptes utilisés
            if ($compteAutoDetecteId) {
                $compteAutoDetecte = $comptesUtilises->firstWhere('id', $compteAutoDetecteId);
                
                // Si le compte auto-détecté n'est pas dans les comptes utilisés, le récupérer quand même
                if (!$compteAutoDetecte) {
                    $compteAutoDetecte = DB::table('plan_comptable')
                        ->where('id', $compteAutoDetecteId)
                        ->select('id', 'code', 'libelle')
                        ->first();
                }
            }

            // Si un seul compte est utilisé ET qu'il correspond au compte auto-détecté
            // OU si un seul compte est utilisé (même sans auto-détection)
            if ($comptesUtilises->count() === 1) {
                $compteUnique = $comptesUtilises->first();
                
                return $this->sendSuccessResponse("Un seul compte détecté, lettrage direct possible", [
                    'data' => [$compteUnique],
                    'auto_detecte' => true,
                    'compte_auto_detecte_id' => $compteUnique->id,
                    'message' => 'Un seul compte détecté, lettrage direct possible'
                ]);
            }

            // Si plusieurs comptes, retourner la liste avec indication du compte auto-détecté
            return $this->sendSuccessResponse("Plusieurs comptes détectés, sélection requise", [
                'data' => $comptesUtilises->toArray(),
                'auto_detecte' => false,
                'compte_auto_detecte_id' => $compteAutoDetecteId,
                'compte_auto_detecte' => $compteAutoDetecte,
                'message' => 'Plusieurs comptes détectés, sélection requise'
            ]);

        } catch (Exception $e) {
            return $this->sendExceptionResponse($e);
        }
    }
}
