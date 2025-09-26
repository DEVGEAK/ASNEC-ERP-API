<?php

namespace Asnec\Referentiels\App\Http\Controllers;

use App\Http\Controllers\ApiResponse;
use Asnec\Referentiels\App\Models\Permission;
use Asnec\Referentiels\App\Models\Module;
use Asnec\Referentiels\App\Http\Services\PermissionFormatter;
use Exception;

class PermissionController extends ApiResponse
{
    protected PermissionFormatter $permissionFormatter;
    public function __construct(PermissionFormatter $permissionFormatter)
    {
        $this->permissionFormatter = $permissionFormatter;
    }
    public function getAllPermissions(): \Illuminate\Http\JsonResponse
    {
        try {
            $permissions = Permission::all()->toArray();
            $restructuredPermissions = $this->permissionFormatter->restructurePermissions($permissions);
            return $this->sendSuccessResponse("Liste des permissions", $restructuredPermissions);
        } catch (Exception $e) {
            return $this->sendErrorResponse($e);
        }
    }

    public function getPermission($id): \Illuminate\Http\JsonResponse
    {
        try {
            $permission = Permission::with('roles')->find($id);
            if (!$permission) {
                return $this->sendErrorResponse("Permission non trouvée", null, 404);
            }
            return $this->sendSuccessResponse("Permission trouvée", $permission);
        } catch (Exception $e) {
            return $this->sendErrorResponse($e);
        }
    }

    public function getPermissionsByModuleSlug($slug): \Illuminate\Http\JsonResponse
    {
        try {
            $module = Module::where('slug', $slug)->first();
            if (!$module) {
                return $this->sendErrorResponse("Module non trouvé", null, 404);
            }
            $permissions = Permission::where('module_id', $module->id)->get()->toArray();
            $restructuredPermissions = $this->permissionFormatter->restructurePermissions($permissions);
            return $this->sendSuccessResponse("Liste des permissions pour le module {$slug}", $restructuredPermissions);
        } catch (Exception $e) {
            return $this->sendErrorResponse($e);
        }
    }
}
