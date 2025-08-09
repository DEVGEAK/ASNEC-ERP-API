<?php

namespace Asnec\Referentiels\App\Http\Controllers;

use App\Http\Controllers\ApiResponse;
use App\Traits\AuthUserTrait;
use Asnec\Facades\ASNEC;
use Asnec\Referentiels\App\Http\Request\StoreGroupRequest;
use Asnec\Referentiels\App\Http\Request\UpdateGroupRequest;
use Asnec\Referentiels\App\Models\Group;
use Exception;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class GroupController extends ApiResponse
{
    use AuthUserTrait;
    
    public function getAllGroups(): \Illuminate\Http\JsonResponse
    {
        /*if(!Gate::allows("list-group")){
            return $this->permissionDeniedResponse();
        }*/
        try {
            \Log::info("GroupController::getAllGroups - Début");
            $groups = Group::with(["users"])->get();
            \Log::info("GroupController::getAllGroups - Succès", ['count' => $groups->count()]);
            return $this->sendSuccessResponse("Liste des groupes", $groups);
        } catch (Exception $e) {
            \Log::error("GroupController::getAllGroups - Erreur", ['error' => $e->getMessage(), 'trace' => $e->getTraceAsString()]);
            return $this->sendErrorResponse($e);
        }
    }

    public function getGroupById($id): \Illuminate\Http\JsonResponse
    {
        try {
            $group = Group::with(["users", "updated_by", "created_by", "delete_by"])->find($id);
            if (!$group) {
                return $this->sendErrorResponse("Groupe non trouvé", null, 404);
            }
            return $this->sendSuccessResponse("Groupe trouvé", $group);
        } catch (Exception $e) {
            return $this->sendErrorResponse($e);
        }
    }

    public function createGroup(StoreGroupRequest $request): \Illuminate\Http\JsonResponse
    {
        try {
            // Filtrer les données validées pour exclure 'users'
            $groupData = collect($request->validated())->except('users')->toArray();
            
            if (!isset($groupData['code_group_sys']) || empty($groupData['code_group_sys'])) {
                $groupData['code_group_sys'] = ASNEC::generateUniqueCode(
                    model: new Group(),
                    column: 'code_group_sys',
                    prefix: 'GRP',
                    length: 10
                );
            }

            $group = Group::create(array_merge($groupData, [
                'created_by' => $this->getAuthenticatedUserId(),
                'slug' => Str::slug($groupData['name']),
            ]));
            if ($request->has("users")) {
                $group->users()->sync($request->input("users"));
            }
            return $this->sendSuccessResponse("Groupe créé avec succès", $group->load("users"), 201);
        } catch (Exception $e) {
            return $this->sendExceptionResponse($e);
        }
    }

    public function updateGroup(UpdateGroupRequest $request, $id): \Illuminate\Http\JsonResponse
    {
        try {
            DB::beginTransaction();

            $group = Group::find($id);
            if (!$group) {
                return $this->sendErrorResponse("Groupe non trouvé", null, 404);
            }

            // Filtrer les données validées pour exclure 'users'
            $groupData = collect($request->validated())->except('users')->toArray();

            $group->update(array_merge($groupData, [
                'updated_by' => $this->getAuthenticatedUserId(),
                'slug' => Str::slug($groupData['name']),
            ]));

            if ($request->has('users')) {
                $group->users()->sync($request->input('users'));
            }

            DB::commit();

            return $this->sendSuccessResponse(
                "Groupe mis à jour avec succès",
                $group->fresh()->load('users'),
                200
            );
        } catch (Exception $e) {
            return $this->sendErrorResponse($e);
        }
    }

    public function deleteGroup($id): \Illuminate\Http\JsonResponse
    {
        try {
            $group = Group::find($id);
            if (!$group) {
                return $this->sendErrorResponse("Groupe non trouvé", null, 404);
            }

            $group->update(['delete_by' => $this->getAuthenticatedUserId()]);
            $group->delete();
            
            return $this->sendSuccessResponse("Groupe supprimé", null);
        } catch (Exception $e) {
            return $this->sendErrorResponse($e);
        }
    }
}
