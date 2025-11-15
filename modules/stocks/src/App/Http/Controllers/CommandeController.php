<?php

namespace Asnec\Stocks\App\Http\Controllers;

use App\Http\Controllers\ApiResponse;
use Asnec\Stocks\App\Http\Request\StoreCommandeRequest;
use Asnec\Stocks\App\Http\Request\UpdateCommandeRequest;
use Asnec\Stocks\App\Models\Commande;
use Asnec\Stocks\App\Services\CommandeService;
use Exception;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;

class CommandeController extends ApiResponse
{
    protected CommandeService $commandeService;

    public function __construct(CommandeService $commandeService)
    {
        $this->commandeService = $commandeService;
    }

    public function index(Request $request): \Illuminate\Http\JsonResponse
    {
        try {
            $filters = $request->only([
                'statut', 'etat', 'statut_archive', 'priorite', 'module',
                'fournisseur_id', 'expression_besoin_id',
                'date_commande_debut', 'date_commande_fin', 'search'
            ]);
            
            if (empty($filters)) {
                $commandes = $this->commandeService->getAllCommandes();
            } else {
                $commandes = $this->commandeService->filterCommandes($filters);
            }
            
            return $this->sendSuccessResponse("Liste des commandes", $commandes);
        } catch (Exception $e) {
            Log::error('Erreur dans CommandeController@index: ' . $e->getMessage());
            return $this->sendExceptionResponse($e);
        }
    }
    /**
     * Liste des commandes avec pagination et filtres
     */
    public function getCommandesFiltered(Request $request): \Illuminate\Http\JsonResponse
    {
        try {
            $filters = $request->only([
                'statut', 'etat', 'statut_livraison', 'statut_archive',
                'priorite', 'module', 'fournisseur_id', 'expression_besoin_id',
                'date_commande_debut', 'date_commande_fin', 'search',
                'sort_by', 'sort_order'
            ]);

            $perPage = (int) $request->input('per_page', 20);
            $commandes = $this->commandeService->getCommandesWithFilters($filters, $perPage);

            return $this->sendSuccessResponse("Liste des commandes filtrées", $commandes);
        } catch (Exception $e) {
            Log::error('Erreur dans CommandeController@getCommandesFiltered: ' . $e->getMessage());
            return $this->sendExceptionResponse($e);
        }
    }

    public function show($id): \Illuminate\Http\JsonResponse
    {
        try {
            $commande = $this->commandeService->getCommandeById($id);
            return $this->sendSuccessResponse("Commande trouvée", $commande);
        } catch (Exception $e) {
            return $this->sendExceptionResponse($e);
        }
    }

    public function store(StoreCommandeRequest $request): \Illuminate\Http\JsonResponse
    {
        try {
            $commande = $this->commandeService->createCommande($request->validated());
            return $this->sendSuccessResponse("Commande créée", $commande);
        } catch (Exception $e) {
            return $this->sendExceptionResponse($e);
        }
    }

    public function update(UpdateCommandeRequest $request, $id): \Illuminate\Http\JsonResponse
    {
        try {
            $commande = $this->commandeService->updateCommande($request->validated(), $id);
            return $this->sendSuccessResponse("Commande modifiée", $commande);
        } catch (\Illuminate\Validation\ValidationException $e) {
            return response()->json([
                'status' => false,
                'msg' => 'Erreur de validation',
                'errors' => $e->errors(),
                'data' => []
            ], 422);
        } catch (Exception $e) {
            return $this->sendExceptionResponse($e);
        }
    }

    public function destroy($id): \Illuminate\Http\JsonResponse
    {
        try {
            $this->commandeService->deleteCommande($id);
            return $this->sendSuccessResponse("Commande supprimée", null);
        } catch (Exception $e) {
            return $this->sendExceptionResponse($e);
        }
    }

    public function getByStatut($statut): \Illuminate\Http\JsonResponse
    {
        try {
            $commandes = $this->commandeService->getCommandesByStatut($statut);
            return $this->sendSuccessResponse("Commandes par statut", $commandes);
        } catch (Exception $e) {
            return $this->sendExceptionResponse($e);
        }
    }

    public function getByFournisseur($fournisseurId): \Illuminate\Http\JsonResponse
    {
        try {
            $commandes = $this->commandeService->getCommandesByFournisseur($fournisseurId);
            return $this->sendSuccessResponse("Commandes par fournisseur", $commandes);
        } catch (Exception $e) {
            return $this->sendExceptionResponse($e);
        }
    }

    public function getByExpressionBesoin($expressionBesoinId): \Illuminate\Http\JsonResponse
    {
        try {
            $commandes = $this->commandeService->getCommandesByExpressionBesoin($expressionBesoinId);
            return $this->sendSuccessResponse("Commandes par expression de besoin", $commandes);
        } catch (Exception $e) {
            return $this->sendExceptionResponse($e);
        }
    }

    public function getEnAttente(): \Illuminate\Http\JsonResponse
    {
        try {
            $commandes = $this->commandeService->getCommandesEnAttente();
            return $this->sendSuccessResponse("Commandes en attente", $commandes);
        } catch (Exception $e) {
            return $this->sendExceptionResponse($e);
        }
    }

    public function getConfirmees(): \Illuminate\Http\JsonResponse
    {
        try {
            $commandes = $this->commandeService->getCommandesConfirmees();
            return $this->sendSuccessResponse("Commandes confirmées", $commandes);
        } catch (Exception $e) {
            return $this->sendExceptionResponse($e);
        }
    }

    public function getLivrees(): \Illuminate\Http\JsonResponse
    {
        try {
            $commandes = $this->commandeService->getCommandesLivrees();
            return $this->sendSuccessResponse("Commandes livrées", $commandes);
        } catch (Exception $e) {
            return $this->sendExceptionResponse($e);
        }
    }

    public function confirm($id): \Illuminate\Http\JsonResponse
    {
        try {
            $commande = $this->commandeService->confirmCommande($id);
            return $this->sendSuccessResponse("Commande confirmée", $commande);
        } catch (Exception $e) {
            return $this->sendExceptionResponse($e);
        }
    }

    public function livrer(Request $request, $id): \Illuminate\Http\JsonResponse
    {
        try {
            $validatedData = $request->validate([
                'livraisons' => 'required|array|min:1',
                'livraisons.*.article_id' => 'required|integer',
                'livraisons.*.quantite_livree' => 'required|numeric|min:0.01',
            ]);

            // TODO: Implémenter la méthode livrerCommande dans le service
            // $commande = $this->commandeService->livrerCommande($id, $validatedData['livraisons']);
            throw new \Exception('Méthode livrerCommande non implémentée');
            return $this->sendSuccessResponse("Commande livrée", $commande);
        } catch (\Illuminate\Validation\ValidationException $e) {
            return response()->json([
                'status' => false,
                'msg' => 'Erreur de validation',
                'errors' => $e->errors(),
                'data' => []
            ], 422);
        } catch (Exception $e) {
            return $this->sendExceptionResponse($e);
        }
    }

    // ================= NOUVELLES MÉTHODES D'ACTIONS =================
    
    public function valider(Request $request, $id): \Illuminate\Http\JsonResponse
    {
        try {
            $validatedData = $request->validate([
                'text_validation' => 'nullable|string|max:1000',
            ]);

            $commande = $this->commandeService->validerCommande($id, $validatedData['text_validation'] ?? null);
            return $this->sendSuccessResponse("Commande validée", $commande);
        } catch (\Illuminate\Validation\ValidationException $e) {
            return response()->json([
                'status' => false,
                'msg' => 'Erreur de validation',
                'errors' => $e->errors(),
                'data' => []
            ], 422);
        } catch (Exception $e) {
            return $this->sendExceptionResponse($e);
        }
    }

    public function viser(Request $request, $id): \Illuminate\Http\JsonResponse
    {
        try {
            $validatedData = $request->validate([
                'text_visa' => 'nullable|string|max:1000',
            ]);

            $commande = $this->commandeService->viserCommande($id, $validatedData['text_visa'] ?? null);
            return $this->sendSuccessResponse("Commande visée", $commande);
        } catch (\Illuminate\Validation\ValidationException $e) {
            return response()->json([
                'status' => false,
                'msg' => 'Erreur de validation',
                'errors' => $e->errors(),
                'data' => []
            ], 422);
        } catch (Exception $e) {
            return $this->sendExceptionResponse($e);
        }
    }

    public function rejeter(Request $request, $id): \Illuminate\Http\JsonResponse
    {
        try {
            $validatedData = $request->validate([
                'motif_rejet' => 'required|string|max:1000',
            ]);

            $commande = $this->commandeService->rejeterCommande($id, $validatedData);
            return $this->sendSuccessResponse("Commande rejetée", $commande);
        } catch (\Illuminate\Validation\ValidationException $e) {
            return response()->json([
                'status' => false,
                'msg' => 'Erreur de validation',
                'errors' => $e->errors(),
                'data' => []
            ], 422);
        } catch (Exception $e) {
            return $this->sendExceptionResponse($e);
        }
    }

    public function traiter($id): \Illuminate\Http\JsonResponse
    {
        try {
            $commande = $this->commandeService->traiterCommande($id);
            return $this->sendSuccessResponse("Commande traitée", $commande);
        } catch (Exception $e) {
            return $this->sendExceptionResponse($e);
        }
    }

    public function annuler(Request $request, $id): \Illuminate\Http\JsonResponse
    {
        try {
            $validatedData = $request->validate([
                'text_annulation' => 'nullable|string|max:1000',
            ]);

            $commande = $this->commandeService->annulerCommande($id, $validatedData['text_annulation'] ?? null);
            return $this->sendSuccessResponse("Commande annulée", $commande);
        } catch (\Illuminate\Validation\ValidationException $e) {
            return response()->json([
                'status' => false,
                'msg' => 'Erreur de validation',
                'errors' => $e->errors(),
                'data' => []
            ], 422);
        } catch (Exception $e) {
            return $this->sendExceptionResponse($e);
        }
    }

    public function archiver($id): \Illuminate\Http\JsonResponse
    {
        try {
            $commande = $this->commandeService->archiverCommande($id);
            return $this->sendSuccessResponse("Commande archivée", $commande);
        } catch (Exception $e) {
            return $this->sendExceptionResponse($e);
        }
    }

    // ================= FILTRES SPÉCIFIQUES =================
    
    public function filterByStatut($statut): \Illuminate\Http\JsonResponse
    {
        try {
            $commandes = $this->commandeService->filterByStatut($statut);
            return $this->sendSuccessResponse("Commandes filtrées par statut", $commandes);
        } catch (Exception $e) {
            return $this->sendExceptionResponse($e);
        }
    }

    public function filterByEtat($etat): \Illuminate\Http\JsonResponse
    {
        try {
            $commandes = $this->commandeService->filterByEtat($etat);
            return $this->sendSuccessResponse("Commandes filtrées par état", $commandes);
        } catch (Exception $e) {
            return $this->sendExceptionResponse($e);
        }
    }

    public function filterByStatutArchivage($statutArchivage): \Illuminate\Http\JsonResponse
    {
        try {
            $commandes = $this->commandeService->filterByStatutArchivage($statutArchivage);
            return $this->sendSuccessResponse("Commandes filtrées par statut d'archivage", $commandes);
        } catch (Exception $e) {
            return $this->sendExceptionResponse($e);
        }
    }

    public function filterByPriorite($priorite): \Illuminate\Http\JsonResponse
    {
        try {
            $commandes = $this->commandeService->filterByPriorite($priorite);
            return $this->sendSuccessResponse("Commandes filtrées par priorité", $commandes);
        } catch (Exception $e) {
            return $this->sendExceptionResponse($e);
        }
    }

    public function filterByModule($module): \Illuminate\Http\JsonResponse
    {
        try {
            $commandes = $this->commandeService->filterByModule($module);
            return $this->sendSuccessResponse("Commandes filtrées par module", $commandes);
        } catch (Exception $e) {
            return $this->sendExceptionResponse($e);
        }
    }
}