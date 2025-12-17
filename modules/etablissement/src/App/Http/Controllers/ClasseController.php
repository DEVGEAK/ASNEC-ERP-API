<?php

namespace Asnec\Etablissement\App\Http\Controllers;

use App\Http\Controllers\ApiResponse;
use Asnec\Etablissement\App\Http\Request\StoreClasseRequest;
use Asnec\Etablissement\App\Http\Request\UpdateClasseRequest;
use Asnec\Etablissement\App\Services\ClasseService;
use Exception;
use Illuminate\Http\Request;

class ClasseController extends ApiResponse
{
    protected ClasseService $classeService;

    public function __construct(ClasseService $classeService)
    {
        $this->classeService = $classeService;
    }

    public function index(Request $request): \Illuminate\Http\JsonResponse
    {
        try {
            $classes = $this->classeService->getAllClasses();
            return $this->sendSuccessResponse("Liste des classes", $classes);
        } catch (Exception $e) {
            return $this->sendExceptionResponse($e);
        }
    }

    public function show($id): \Illuminate\Http\JsonResponse
    {
        try {
            $classe = $this->classeService->getAllClasses($id);
            return $this->sendSuccessResponse("Classe trouvée", $classe);
        } catch (Exception $e) {
            return $this->sendExceptionResponse($e);
        }
    }

    public function store(StoreClasseRequest $request): \Illuminate\Http\JsonResponse
    {
        try {
            $classe = $this->classeService->createClasse($request->validated());
            return $this->sendSuccessResponse("Classe créée", $classe);
        } catch (Exception $e) {
            return $this->sendExceptionResponse($e);
        }
    }

    public function update(UpdateClasseRequest $request, $id): \Illuminate\Http\JsonResponse
    {
        try {
            $classe = $this->classeService->updateClasse($request->validated(), $id);
            return $this->sendSuccessResponse("Classe modifiée", $classe);
        } catch (Exception $e) {
            return $this->sendExceptionResponse($e);
        }
    }

    public function destroy($id): \Illuminate\Http\JsonResponse
    {
        try {
            $this->classeService->deleteClasse($id);
            return $this->sendSuccessResponse("Classe supprimée", null);
        } catch (Exception $e) {
            return $this->sendExceptionResponse($e);
        }
    }

    public function getByDepartment($departmentId): \Illuminate\Http\JsonResponse
    {
        try {
            $classes = $this->classeService->getClassesByDepartment($departmentId);
            return $this->sendSuccessResponse("Classes par département", $classes);
        } catch (Exception $e) {
            return $this->sendExceptionResponse($e);
        }
    }

    public function getByNiveau($niveauId): \Illuminate\Http\JsonResponse
    {
        try {
            $classes = $this->classeService->getClassesByNiveau($niveauId);
            return $this->sendSuccessResponse("Classes par niveau", $classes);
        } catch (Exception $e) {
            return $this->sendExceptionResponse($e);
        }
    }

    public function getActive(): \Illuminate\Http\JsonResponse
    {
        try {
            $classes = $this->classeService->getActiveClasses();
            return $this->sendSuccessResponse("Classes actives", $classes);
        } catch (Exception $e) {
            return $this->sendExceptionResponse($e);
        }
    }

    public function getElevesByClasse($id): \Illuminate\Http\JsonResponse
    {
        try {
            $eleves = $this->classeService->getElevesByClasse($id);
            return $this->sendSuccessResponse("Élèves de la classe", $eleves);
        } catch (Exception $e) {
            return $this->sendExceptionResponse($e);
        }
    }
}

