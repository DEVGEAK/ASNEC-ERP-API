<?php

namespace Asnec\Stocks\App\Http\Controllers;

use App\Http\Controllers\ApiResponse;
use Asnec\Stocks\App\Http\Request\StoreEntreeRequest;
use Asnec\Stocks\App\Http\Request\UpdateEntreeRequest;
use Asnec\Stocks\App\Models\Entree;
use Asnec\Stocks\App\Services\EntreeService;
use Exception;
use Illuminate\Http\Request;

class EntreeController extends ApiResponse
{
    protected EntreeService $entreeService;

    public function __construct(EntreeService $entreeService)
    {
        $this->entreeService = $entreeService;
    }

    public function index(Request $request): \Illuminate\Http\JsonResponse
    {
        try {
            $filters = $request->only([
                'type_entree', 'statut', 'entrepot_id', 'fournisseur_id', 
                'date_debut', 'date_fin', 'search'
            ]);
            $entrees = $this->entreeService->filterEntrees($filters);
            return $this->sendSuccessResponse("Liste des entrées", $entrees);
        } catch (Exception $e) {
            return $this->sendExceptionResponse($e);
        }
    }

    public function show($id): \Illuminate\Http\JsonResponse
    {
        try {
            $entree = $this->entreeService->getAllEntrees($id);
            return $this->sendSuccessResponse("Entrée trouvée", $entree);
        } catch (Exception $e) {
            return $this->sendExceptionResponse($e);
        }
    }

    public function store(StoreEntreeRequest $request): \Illuminate\Http\JsonResponse
    {
        try {
            $entree = $this->entreeService->createEntree($request->validated());
            return $this->sendSuccessResponse("Entrée créée", $entree);
        } catch (Exception $e) {
            return $this->sendExceptionResponse($e);
        }
    }

    public function update(UpdateEntreeRequest $request, $id): \Illuminate\Http\JsonResponse
    {
        try {
            $entree = $this->entreeService->updateEntree($request->validated(), $id);
            return $this->sendSuccessResponse("Entrée modifiée", $entree);
        } catch (Exception $e) {
            return $this->sendExceptionResponse($e);
        }
    }

    public function destroy($id): \Illuminate\Http\JsonResponse
    {
        try {
            $entree = Entree::findOrFail($id);
            
            if ($entree->statut === 'VALIDEE') {
                throw new Exception("Impossible de supprimer une entrée validée");
            }
            
            $entree->delete();
            return $this->sendSuccessResponse("Entrée supprimée", $entree);
        } catch (Exception $e) {
            return $this->sendExceptionResponse($e);
        }
    }

    public function getByType($type): \Illuminate\Http\JsonResponse
    {
        try {
            $entrees = $this->entreeService->getEntreesByType($type);
            return $this->sendSuccessResponse("Entrées par type", $entrees);
        } catch (Exception $e) {
            return $this->sendExceptionResponse($e);
        }
    }

    public function getByStatut($statut): \Illuminate\Http\JsonResponse
    {
        try {
            $entrees = $this->entreeService->getEntreesByStatut($statut);
            return $this->sendSuccessResponse("Entrées par statut", $entrees);
        } catch (Exception $e) {
            return $this->sendExceptionResponse($e);
        }
    }

    public function getByEntrepot($entrepotId): \Illuminate\Http\JsonResponse
    {
        try {
            $entrees = $this->entreeService->getEntreesByEntrepot($entrepotId);
            return $this->sendSuccessResponse("Entrées par entrepôt", $entrees);
        } catch (Exception $e) {
            return $this->sendExceptionResponse($e);
        }
    }

    public function getByFournisseur($fournisseurId): \Illuminate\Http\JsonResponse
    {
        try {
            $entrees = $this->entreeService->getEntreesByFournisseur($fournisseurId);
            return $this->sendSuccessResponse("Entrées par fournisseur", $entrees);
        } catch (Exception $e) {
            return $this->sendExceptionResponse($e);
        }
    }

    public function getValidated(): \Illuminate\Http\JsonResponse
    {
        try {
            $entrees = $this->entreeService->getValidatedEntrees();
            return $this->sendSuccessResponse("Entrées validées", $entrees);
        } catch (Exception $e) {
            return $this->sendExceptionResponse($e);
        }
    }

    public function getBrouillons(): \Illuminate\Http\JsonResponse
    {
        try {
            $entrees = $this->entreeService->getBrouillonEntrees();
            return $this->sendSuccessResponse("Entrées en brouillon", $entrees);
        } catch (Exception $e) {
            return $this->sendExceptionResponse($e);
        }
    }

    public function getCommandesForEntree(): \Illuminate\Http\JsonResponse
    {
        try {
            $commandes = $this->entreeService->getCommandesForEntree();
            return $this->sendSuccessResponse("Commandes disponibles pour entrée", $commandes);
        } catch (Exception $e) {
            return $this->sendExceptionResponse($e);
        }
    }

    public function validate($id): \Illuminate\Http\JsonResponse
    {
        try {
            $entree = $this->entreeService->validateEntree($id);
            return $this->sendSuccessResponse("Entrée validée", $entree);
        } catch (Exception $e) {
            return $this->sendExceptionResponse($e);
        }
    }

    public function cancel($id): \Illuminate\Http\JsonResponse
    {
        try {
            $entree = $this->entreeService->cancelEntree($id);
            return $this->sendSuccessResponse("Entrée annulée", $entree);
        } catch (Exception $e) {
            return $this->sendExceptionResponse($e);
        }
    }

    public function getByCommande($commandeId): \Illuminate\Http\JsonResponse
    {
        try {
            $entrees = $this->entreeService->getEntreesByCommande($commandeId);
            return $this->sendSuccessResponse("Entrées par commande", $entrees);
        } catch (Exception $e) {
            return $this->sendExceptionResponse($e);
        }
    }
}