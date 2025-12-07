<?php

namespace Asnec\Comptabilite\App\Http\Controllers;

use App\Http\Controllers\ApiResponse;
use Asnec\Comptabilite\App\Http\Requests\StoreEtiquetteTiersRequest;
use Asnec\Comptabilite\App\Http\Requests\UpdateEtiquetteTiersRequest;
use Asnec\Comptabilite\App\Interfaces\IEtiquetteTiersService;
use Asnec\Comptabilite\App\Models\EtiquetteTiers;
use Exception;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;

class EtiquetteTiersController extends ApiResponse
{
    protected IEtiquetteTiersService $etiquetteTiersService;

    public function __construct(IEtiquetteTiersService $etiquetteTiersService)
    {
        $this->etiquetteTiersService = $etiquetteTiersService;
    }

    /**
     * Afficher la liste des étiquettes tiers
     */
    public function index(Request $request): \Illuminate\Http\JsonResponse
    {
        try {
            $filters = $request->only(['name', 'search', 'actif']);
            $etiquettes = $this->etiquetteTiersService->filterEtiquetteTiers($filters);
            return $this->sendSuccessResponse("Liste des étiquettes tiers", $etiquettes);
        } catch (Exception $e) {
            Log::error("EtiquetteTiersController::index - Erreur", ['error' => $e->getMessage(), 'trace' => $e->getTraceAsString()]);
            return $this->sendErrorResponse($e);
        }
    }

    /**
     * Afficher une étiquette tiers spécifique
     */
    public function show($id): \Illuminate\Http\JsonResponse
    {
        try {
            $etiquette = $this->etiquetteTiersService->getAllEtiquetteTiers($id);
            return $this->sendSuccessResponse("Étiquette tiers trouvée", $etiquette);
        } catch (Exception $e) {
            return $this->sendErrorResponse($e);
        }
    }

    /**
     * Créer une nouvelle étiquette tiers
     */
    public function store(StoreEtiquetteTiersRequest $request): \Illuminate\Http\JsonResponse
    {
        try {
            $etiquette = $this->etiquetteTiersService->createEtiquetteTiers($request->validated());
            return $this->sendSuccessResponse("Étiquette tiers créée avec succès", $etiquette, 201);
        } catch (Exception $e) {
            Log::error("EtiquetteTiersController::store - Erreur", ['error' => $e->getMessage(), 'trace' => $e->getTraceAsString()]);
            return $this->sendExceptionResponse($e);
        }
    }

    /**
     * Mettre à jour une étiquette tiers
     */
    public function update(UpdateEtiquetteTiersRequest $request, $id): \Illuminate\Http\JsonResponse
    {
        try {
            $etiquette = $this->etiquetteTiersService->updateEtiquetteTiers($request->validated(), $id);
            return $this->sendSuccessResponse("Étiquette tiers modifiée avec succès", $etiquette, 200);
        } catch (Exception $e) {
            Log::error("EtiquetteTiersController::update - Erreur", ['error' => $e->getMessage(), 'trace' => $e->getTraceAsString()]);
            return $this->sendErrorResponse($e);
        }
    }

    /**
     * Supprimer une étiquette tiers
     */
    public function destroy($id): \Illuminate\Http\JsonResponse
    {
        try {
            $this->etiquetteTiersService->deleteEtiquetteTiers($id);
            return $this->sendSuccessResponse("Étiquette tiers supprimée avec succès", null);
        } catch (Exception $e) {
            return $this->sendErrorResponse($e);
        }
    }

    /**
     * Obtenir les étiquettes actives
     */
    public function getActifs(): \Illuminate\Http\JsonResponse
    {
        try {
            $etiquettes = EtiquetteTiers::actifs()->orderBy('id', 'desc')->get();
            return $this->sendSuccessResponse("Liste des étiquettes tiers actives", $etiquettes);
        } catch (Exception $e) {
            return $this->sendErrorResponse($e);
        }
    }

    /**
     * Toggle le statut actif d'une étiquette
     */
    public function toggleActif($id): \Illuminate\Http\JsonResponse
    {
        try {
            $etiquette = EtiquetteTiers::findOrFail($id);
            $etiquette->actif = !$etiquette->actif;
            $etiquette->save();
            
            return $this->sendSuccessResponse(
                $etiquette->actif ? "Étiquette tiers activée" : "Étiquette tiers désactivée",
                $etiquette
            );
        } catch (Exception $e) {
            return $this->sendErrorResponse($e);
        }
    }
}

