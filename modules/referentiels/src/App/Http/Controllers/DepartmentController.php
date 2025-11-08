<?php

namespace Asnec\Referentiels\App\Http\Controllers;

use App\Http\Controllers\ApiResponse;
use Asnec\Referentiels\App\Http\Request\StoreDepartmentRequest;
use Asnec\Referentiels\App\Http\Request\UpdateDepartmentRequest;
use Asnec\Referentiels\app\Models\Department;
use Asnec\Referentiels\App\Services\DepartmentService;
use Exception;
use Illuminate\Http\Request;

class DepartmentController extends ApiResponse
{
    protected DepartmentService $departmentService;

    public function __construct(DepartmentService $departmentService)
    {
        $this->departmentService = $departmentService;
    }
    public function getAllDepartments(): \Illuminate\Http\JsonResponse
    {
        try {
            $departments = $this->departmentService->getAllDepartments();
            return $this->sendSuccessResponse("Liste des départements", $departments);
        } catch (Exception $e) {
            return $this->sendExceptionResponse($e);
        }
    }

    public function getAllDirections(): \Illuminate\Http\JsonResponse
    {
        try {
            $departments = $this->departmentService->getAllDepartments();
            return $this->sendSuccessResponse("Liste des départements de type direction", $departments);
        } catch (Exception $e) {
            return $this->sendExceptionResponse($e);
        }
    }
    public function getDepartmentById($id): \Illuminate\Http\JsonResponse
    {
        try {
            $department = $this->departmentService->getAllDepartments($id);
            return $this->sendSuccessResponse("Département trouvé", $department);
        } catch (Exception $e) {
            return $this->sendExceptionResponse($e);
        }
    }
    public function createDepartment(StoreDepartmentRequest $request): \Illuminate\Http\JsonResponse
    {
        try {
            $department = $this->departmentService->createDepartment($request->validated());
            return $this->sendSuccessResponse("Département créé", $department);
        } catch (Exception $e) {
            return $this->sendExceptionResponse($e);
        }
    }

    public function getAllAssureurs(): \Illuminate\Http\JsonResponse
    {
        try {
            $assureurs = $this->departmentService->getAllAssureurs();
            return $this->sendSuccessResponse('Liste des assureurs.', $assureurs);
        } catch (Exception $e) {
            return $this->sendExceptionResponse($e);
        }
    }

    public function getAllServices(): \Illuminate\Http\JsonResponse
    {
        try {
            $data = $this->departmentService->getAllServices();
            return $this->sendSuccessResponse('Liste des services.', $data);
        } catch (Exception $e) {
            return $this->sendExceptionResponse($e);
        }
    }

    public function getAllPartenairesPrescripteurs(): \Illuminate\Http\JsonResponse
    {
        try {
            $partenairesPrescripteurs = $this->departmentService->getAllPartenairesPrescripteurs();
            return $this->sendSuccessResponse('Liste des partenaires prescripteurs.', $partenairesPrescripteurs);
        } catch (Exception $e) {
            return $this->sendExceptionResponse($e);
        }
    }

    public function getAllFournisseurs(): \Illuminate\Http\JsonResponse
    {
        try {
            $data = $this->departmentService->getAllFournisseurs();
            return $this->sendSuccessResponse('Liste des fournisseurs.', $data);
        } catch (Exception $e) {
            return $this->sendExceptionResponse($e);
        }
    }

    public function getDepartementModuleAcceuil(): \Illuminate\Http\JsonResponse
    {
        try {
            $data = $this->departmentService->getDepartmentModuleAcceuil();
            return $this->sendSuccessResponse("Liste des services destinés à affiché à l'acceuil", $data);
        } catch (Exception $e) {
            return $this->sendExceptionResponse($e);
        }
    }

    public function updateDepartment(UpdateDepartmentRequest $request, int $id): \Illuminate\Http\JsonResponse
    {
        try {
            $department = $this->departmentService->updateDepartment($request->validated(), $id);
            return $this->sendSuccessResponse("Département modifié", $department);
        } catch (Exception $e) {
            return $this->sendExceptionResponse($e);
        }
    }

    public function deleteDepartment($id): \Illuminate\Http\JsonResponse
    {
        try {
            $department = Department::find($id);
            $department->delete();
            return $this->sendSuccessResponse("Département supprimé", $department);
        } catch (Exception $e) {
            return $this->sendExceptionResponse($e);
        }
    }

    /**
     * Get departments by steps
     * @param array $steps
     * @return \Illuminate\Http\JsonResponse
     */
    public function getDepartmentsBySteps()
    {
        try {
            $departments = $this->departmentService->getDepartmentsBySteps([1]);
            return $this->sendSuccessResponse("Liste des départements", $departments);
        } catch (\Exception $e) {
            return $this->sendErrorResponse($e);
        }
    }

    public function getDepartmentsTwo()
    {
        try {
            $departments = $this->departmentService->getDepartmentsBySteps([2]);
            return $this->sendSuccessResponse("Liste des départements", $departments);
        } catch (\Exception $e) {
            return $this->sendErrorResponse($e);
        }
    }

    public function getDepartmentsFree()
    {
        try {
            $departments = $this->departmentService->getDepartmentsBySteps([3]);
            return $this->sendSuccessResponse("Liste des départements", $departments);
        } catch (\Exception $e) {
            return $this->sendErrorResponse($e);
        }
    }

    public function getDepartmentsFour()
    {
        try {
            $departments = $this->departmentService->getDepartmentsBySteps([4]);
            return $this->sendSuccessResponse("Liste des départements", $departments);
        } catch (\Exception $e) {
            return $this->sendErrorResponse($e);
        }
    }

    public function getDepartmentsFive()
    {
        try {
            $departments = $this->departmentService->getDepartmentsBySteps([5]);
            return $this->sendSuccessResponse("Liste des départements", $departments);
        } catch (\Exception $e) {
            return $this->sendErrorResponse($e);
        }
    }

    //
    public function getDepartmentsByStep(int $step)
    {
        try {
            $departments = $this->departmentService->getDepartmentsBySteps([$step]);
            return $this->sendSuccessResponse("Liste des départements", $departments);
        } catch (\Exception $e) {
            return $this->sendErrorResponse($e);
        }
    }

    public function getDepartmentsByType(string $type)
    {
        try {
            $departments = $this->departmentService->getDepartmentsByType($type);
            return $this->sendSuccessResponse("Liste des départements", $departments);
        } catch (\Exception $e) {
            return $this->sendErrorResponse($e);
        }
    }

    /**
     * Filtrer les départements selon plusieurs critères
     * @param Request $request
     * @return \Illuminate\Http\JsonResponse
     */
    public function filterDepartments(Request $request): \Illuminate\Http\JsonResponse
    {
        try {
            $filters = $request->only(['service_urgence', 'visible_acceuil', 'status', 'type_slugs']);
            
            // Valider le format des type_slugs si fourni
            if (isset($filters['type_slugs'])) {
                if (is_string($filters['type_slugs'])) {
                    $filters['type_slugs'] = explode(',', $filters['type_slugs']);
                }
                $filters['type_slugs'] = array_filter($filters['type_slugs']);
            }

            $departments = $this->departmentService->filterDepartments($filters);
            return $this->sendSuccessResponse("Liste des départements filtrés", $departments);
        } catch (\Exception $e) {
            return $this->sendErrorResponse($e);
        }
    }

    /**
     * Toggle status_system d'un département (active/désactive)
     * @param int $id
     * @return \Illuminate\Http\JsonResponse
     */
    public function toggleStatusSystem(int $id): \Illuminate\Http\JsonResponse
    {
        try {
            $department = $this->departmentService->toggleStatusSystem($id);
            $status = $department->status_system === 1 ? 'activé' : 'désactivé';
            return $this->sendSuccessResponse("Département $status", $department);
        } catch (Exception $e) {
            return $this->sendExceptionResponse($e);
        }
    }
}
