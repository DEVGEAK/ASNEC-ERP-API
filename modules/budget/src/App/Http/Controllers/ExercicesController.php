<?php

namespace Asnec\Budget\App\Http\Controllers;

use App\Http\Controllers\ApiResponse;
use Asnec\Budget\App\Http\Request\StoreExercicesRequest;
use Asnec\Budget\App\Http\Request\UpdateExercicesRequest;
use Asnec\Budget\App\Models\Exercices;
use Asnec\Budget\App\Services\ExercicesService;
use Exception;
use Illuminate\Http\Request;

class ExercicesController extends ApiResponse
{
    protected ExercicesService $exercicesService;

    public function __construct(ExercicesService $exercicesService)
    {
        $this->exercicesService = $exercicesService;
    }

    public function index(Request $request): \Illuminate\Http\JsonResponse
    {
        try {
            $filters = $request->only(['name', 'statut', 'devise', 'annee', 'search']);
            $exercices = $this->exercicesService->filterExercices($filters);
            return $this->sendSuccessResponse("Liste des exercices", $exercices);
        } catch (Exception $e) {
            return $this->sendErrorResponse($e);
        }
    }

    public function show($id): \Illuminate\Http\JsonResponse
    {
        try {
            $exercices = $this->exercicesService->getAllExercices($id);
            return $this->sendSuccessResponse("Exercice trouvé", $exercices);
        } catch (Exception $e) {
            return $this->sendErrorResponse($e);
        }
    }

    public function store(StoreExercicesRequest $request): \Illuminate\Http\JsonResponse
    {
        try {
            $exercices = $this->exercicesService->createExercices($request->validated());
            return $this->sendSuccessResponse("Exercice créé", $exercices);
        } catch (Exception $e) {
            return $this->sendErrorResponse($e);
        }
    }

    public function update(UpdateExercicesRequest $request, $id): \Illuminate\Http\JsonResponse
    {
        try {
            $exercices = $this->exercicesService->updateExercices($request->validated(), $id);
            return $this->sendSuccessResponse("Exercice mis à jour", $exercices);
        } catch (Exception $e) {
            return $this->sendErrorResponse($e);
        }
    }

    public function destroy($id): \Illuminate\Http\JsonResponse
    {
        try {
            $this->exercicesService->deleteExercices($id);
            return $this->sendSuccessResponse("Exercice supprimé");
        } catch (Exception $e) {
            return $this->sendErrorResponse($e);
        }
    }

    public function getStats($id): \Illuminate\Http\JsonResponse
    {
        try {
            $stats = $this->exercicesService->getStats($id);
            return $this->sendSuccessResponse("Statistiques de l'exercice", $stats);
        } catch (Exception $e) {
            return $this->sendErrorResponse($e);
        }
    }

    public function getByName($name): \Illuminate\Http\JsonResponse
    {
        try {
            $exercices = Exercices::with(['created_by', 'updated_by'])->byName($name)->get();
            return $this->sendSuccessResponse("Exercices trouvés", $exercices);
        } catch (Exception $e) {
            return $this->sendErrorResponse($e);
        }
    }

    public function getByStatut($statut): \Illuminate\Http\JsonResponse
    {
        try {
            $exercices = Exercices::with(['created_by', 'updated_by'])->byStatut($statut)->get();
            return $this->sendSuccessResponse("Exercices trouvés", $exercices);
        } catch (Exception $e) {
            return $this->sendErrorResponse($e);
        }
    }

    public function search(Request $request): \Illuminate\Http\JsonResponse
    {
        try {
            $filters = $request->only(['name', 'statut', 'devise', 'annee', 'search']);
            $exercices = $this->exercicesService->filterExercices($filters);
            return $this->sendSuccessResponse("Résultats de recherche", $exercices);
        } catch (Exception $e) {
            return $this->sendErrorResponse($e);
        }
    }
}