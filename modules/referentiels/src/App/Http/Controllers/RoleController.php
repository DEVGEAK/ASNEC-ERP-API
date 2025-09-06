<?php

namespace Asnec\Referentiels\App\Http\Controllers;

use App\Http\Controllers\ApiResponse;
use App\Traits\AuthUserTrait;
use Asnec\Referentiels\App\Http\Request\StoreRoleRequest;
use Asnec\Referentiels\App\Http\Request\UpdateRoleRequest;
use Asnec\Referentiels\App\Models\Role;
use Exception;
use Asnec\Facades\ASNEC;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class RoleController extends ApiResponse
{
    use AuthUserTrait;

    public function getAllRoles(): \Illuminate\Http\JsonResponse
    {
        try {
            \Log::info("RoleController::getAllRoles - Début");
            $roles = Role::with(["permissions", "users"])->get();
            \Log::info("RoleController::getAllRoles - Succès", ['count' => $roles->count()]);
            return $this->sendSuccessResponse("Liste des rôles", $roles);
        } catch (Exception $e) {
            \Log::error("RoleController::getAllRoles - Erreur", ['error' => $e->getMessage(), 'trace' => $e->getTraceAsString()]);
            return $this->sendErrorResponse($e);
        }
    }
    public function getRole($id): \Illuminate\Http\JsonResponse
    {
        try {
            $role = Role::with(["permissions", "users", "updated_by", "created_by", "delete_by"])->find($id);
            if (!$role) {
                return $this->sendErrorResponse("Rôle non trouvé", null, 404);
            }
            return $this->sendSuccessResponse("Rôle trouvé", $role);
        } catch (Exception $e) {
            return $this->sendErrorResponse($e);
        }
    }
    public function createRole(StoreRoleRequest $request): \Illuminate\Http\JsonResponse
    {
        try {
            $roleData = $request->only(['name', 'description', 'status']);
            $roleData['code_role_sys'] = ASNEC::generateUniqueCode(
                model: new Role(),
                column: 'code_role_sys',
                prefix: 'ROL',
                length: 10
            );

            $role = Role::create(array_merge($roleData, [
                'created_by' => $this->getAuthenticatedUserId(),
                'slug' => Str::slug($roleData['name']),
            ]));

            if ($request->has("permissions")) {
                $role->permissions()->sync($request->input("permissions"));
            }

            return $this->sendSuccessResponse("Rôle créé avec succès", $role->load("permissions", "users"), 201);
        } catch (Exception $e) {
            return $this->sendExceptionResponse($e);
        }
    }
    public function updateRole($id, UpdateRoleRequest $request): \Illuminate\Http\JsonResponse
    {
        try {
            DB::beginTransaction();

            $role = Role::find($id);
            if (!$role) {
                return $this->sendErrorResponse("Rôle non trouvé", null, 404);
            }

            $roleData = $request->only(['name', 'description', 'status']);

            $role->update(array_merge($roleData, [
                'updated_by' => $this->getAuthenticatedUserId(),
                'slug' => Str::slug($roleData['name']),
            ]));

            if ($request->has('permissions')) {
                $role->permissions()->sync($request->input('permissions'));
            }

            DB::commit();

            return $this->sendSuccessResponse(
                "Rôle mis à jour avec succès",
                $role->fresh()->load('permissions', 'users'),
                200
            );
        } catch (Exception $e) {
            DB::rollBack();
            return $this->sendErrorResponse($e);
        }
    }
    public function deleteRole($id): \Illuminate\Http\JsonResponse
    {
        try {
            $role = Role::find($id);
            if (!$role) {
                return $this->sendErrorResponse("Rôle non trouvé", null, 404);
            }

            $role->update(['delete_by' => $this->getAuthenticatedUserId()]);
            $role->delete();

            return $this->sendSuccessResponse("Rôle supprimé", null);
        } catch (Exception $e) {
            return $this->sendErrorResponse($e);
        }
    }

    /**
     * Toggle status_system d'un rôle (active/désactive)
     * @param int $id
     * @return \Illuminate\Http\JsonResponse
     */
    public function toggleStatusSystem(int $id): \Illuminate\Http\JsonResponse
    {
        try {
            $role = Role::findOrFail($id);
            
            // Toggle : si status_system = 1, on met 0, sinon on met 1
            $role->status_system = $role->status_system === 1 ? 0 : 1;
            $role->updated_by = $this->getAuthenticatedUserId();
            $role->save();
            
            $status = $role->status_system === 1 ? 'activé' : 'désactivé';
            return $this->sendSuccessResponse("Rôle $status", $role->load(['permissions', 'users']));
        } catch (Exception $e) {
            return $this->sendErrorResponse($e);
        }
    }
}
