<?php

namespace Asnec\Referentiels\App\Http\Controllers;

use App\Http\Controllers\ApiResponse;
use App\Traits\AuthUserTrait;
use Asnec\Referentiels\App\Http\Request\StoreTypeDepartmentRequest;
use Asnec\Referentiels\App\Http\Request\UpdateTypeDepartmentRequest;
use Asnec\Referentiels\App\Models\TypeDepartment;
use Exception;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use ASNEC;

class TypeDepartmentController extends ApiResponse
{
    use AuthUserTrait;

    public function getAllTypeDepartments(): \Illuminate\Http\JsonResponse
    {
        try {
            $types = TypeDepartment::with(["created_by", "updated_by"])->get();
            return $this->sendSuccessResponse("Liste des types de département", $types);
        } catch (Exception $e) {
            return $this->sendErrorResponse($e);
        }
    }

    public function getTypeDepartmentById($id): \Illuminate\Http\JsonResponse
    {
        try {
            $type = TypeDepartment::with(["created_by", "updated_by"])->find($id);
            if (!$type) {
                return $this->sendErrorResponse("Type de département non trouvé", null, 404);
            }
            return $this->sendSuccessResponse("Type de département trouvé", $type);
        } catch (Exception $e) {
            return $this->sendErrorResponse($e);
        }
    }

    public function createTypeDepartment(StoreTypeDepartmentRequest $request): \Illuminate\Http\JsonResponse
    {
        try {
            $data = $request->validated();
            if (!isset($data['code_type_department_sys']) || empty($data['code_type_department_sys'])) {
                if (class_exists('Asnec\\Facades\\ASNEC')) {
                    $data['code_type_department_sys'] = \Asnec\Facades\ASNEC::generateUniqueCode(
                        model: new TypeDepartment(),
                        column: 'code_type_department_sys',
                        prefix: 'TDP',
                        length: 10
                    );
                } else {
                    $data['code_type_department_sys'] = uniqid('TDP');
                }
            }
            $type = TypeDepartment::create(array_merge($data, [
                'created_by' => $this->getAuthenticatedUserId(),
                'slug' => Str::slug($data['name']),
            ]));
            return $this->sendSuccessResponse("Type de département créé avec succès", $type, 201);
        } catch (Exception $e) {
            return $this->sendExceptionResponse($e);
        }
    }

    public function updateTypeDepartment(UpdateTypeDepartmentRequest $request, $id): \Illuminate\Http\JsonResponse
    {
        try {
            DB::beginTransaction();
            $type = TypeDepartment::find($id);
            if (!$type) {
                return $this->sendErrorResponse("Type de département non trouvé", null, 404);
            }
            $data = $request->validated();
            $type->update(array_merge($data, [
                'updated_by' => $this->getAuthenticatedUserId(),
                'slug' => Str::slug($data['name']),
            ]));
            DB::commit();
            return $this->sendSuccessResponse("Type de département mis à jour avec succès", $type->fresh(), 200);
        } catch (Exception $e) {
            return $this->sendErrorResponse($e);
        }
    }

    public function deleteTypeDepartment($id): \Illuminate\Http\JsonResponse
    {
        try {
            $type = TypeDepartment::find($id);
            if (!$type) {
                return $this->sendErrorResponse("Type de département non trouvé", null, 404);
            }
            $type->update(['delete_by' => $this->getAuthenticatedUserId()]);
            $type->delete();
            return $this->sendSuccessResponse("Type de département supprimé", null);
        } catch (Exception $e) {
            return $this->sendErrorResponse($e);
        }
    }
}
