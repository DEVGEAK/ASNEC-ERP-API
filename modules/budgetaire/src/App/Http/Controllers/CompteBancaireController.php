<?php

namespace Asnec\Budgetaire\App\Http\Controllers;

use App\Http\Controllers\ApiResponse;
use Asnec\Budgetaire\App\Http\Requests\StoreCompteBancaireRequest;
use Asnec\Budgetaire\App\Http\Requests\UpdateCompteBancaireRequest;
use Asnec\Budgetaire\App\Models\CompteBancaire;
use Asnec\Budgetaire\App\Services\CompteBancaireService;
use Exception;

class CompteBancaireController extends ApiResponse
{
    protected CompteBancaireService $compteBancaireService;

    public function __construct(CompteBancaireService $compteBancaireService)
    {
        $this->compteBancaireService = $compteBancaireService;
    }

    public function getAllComptes(): \Illuminate\Http\JsonResponse
    {
        try {
            $comptes = $this->compteBancaireService->getAllComptes();
            return $this->sendSuccessResponse("Liste des comptes bancaires", $comptes);
        } catch (Exception $e) {
            return $this->sendExceptionResponse($e);
        }
    }

    public function getCompteById($id): \Illuminate\Http\JsonResponse
    {
        try {
            $compte = $this->compteBancaireService->getAllComptes($id);
            return $this->sendSuccessResponse("Compte bancaire trouvé", $compte);
        } catch (Exception $e) {
            return $this->sendExceptionResponse($e);
        }
    }

    public function createCompte(StoreCompteBancaireRequest $request): \Illuminate\Http\JsonResponse
    {
        try {
            $compte = $this->compteBancaireService->createCompte($request->validated());
            return $this->sendSuccessResponse("Compte bancaire créé", $compte);
        } catch (Exception $e) {
            return $this->sendExceptionResponse($e);
        }
    }

    public function updateCompte(UpdateCompteBancaireRequest $request, int $id): \Illuminate\Http\JsonResponse
    {
        try {
            $compte = $this->compteBancaireService->updateCompte($request->validated(), $id);
            return $this->sendSuccessResponse("Compte bancaire modifié", $compte);
        } catch (Exception $e) {
            return $this->sendExceptionResponse($e);
        }
    }

    public function deleteCompte($id): \Illuminate\Http\JsonResponse
    {
        try {
            $compte = CompteBancaire::find($id);
            $compte->delete();
            return $this->sendSuccessResponse("Compte bancaire supprimé", $compte);
        } catch (Exception $e) {
            return $this->sendExceptionResponse($e);
        }
    }
}
