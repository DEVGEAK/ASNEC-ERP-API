<?php

namespace Asnec\Users\App\Http\Controllers;

use App\Http\Controllers\ApiResponse;
use Asnec\Users\app\Models\User;
use Exception;

class UserController extends ApiResponse
{
    protected $relations = [
        "agent"=>[
            "personne",
            "departments"
        ],
        "groups",
        "roles.permissions",
    ];
    public function getAllUsers(): \Illuminate\Http\JsonResponse
    {
        try {
            $users = User::with($this->relations)->get();
            return $this->sendSuccessResponse("Liste des utilisateurs", $users);
        } catch (Exception $e) {
            return $this->sendErrorResponse($e);
        }
    }

    public function getUserById($id): \Illuminate\Http\JsonResponse
    {
        try {
            $user = User::with($this->relations)->find($id);
            if (!$user) {
                return $this->sendErrorResponse("Utilisateur non trouvé", null, 404);
            }
            return response()->json([
                "status" => true,
                "msg" => "Connexion réussie",
                "data" => [
                    "user" => $user->load("agent.personne", "agent.departments",
                        "agent.departments.category", "agent.departments.type"),
                    "current_department" => $user->agent ? $user->agent->currentDepartment() : null, // Charger séparément
                ]
            ], 200);
        } catch (Exception $e) {
            return $this->sendErrorResponse($e);
        }
    }

    public function deleteUser($id): \Illuminate\Http\JsonResponse
    {
        try {
            $user = User::find($id);
            if (!$user) {
                return $this->sendErrorResponse("Utilisateur non trouvé", null, 404);
            }
            return $this->sendSuccessResponse("L'utilisateur a été supprimé avec succès", null, 204);
        }catch (\Exception $e){
            return $this->sendExceptionResponse($e);
        }
    }

    /**
     * Toggle status_system d'un utilisateur (active/désactive)
     * @param int $id
     * @return \Illuminate\Http\JsonResponse
     */
    public function toggleStatusSystem(int $id): \Illuminate\Http\JsonResponse
    {
        try {
            $user = User::findOrFail($id);
            
            // Toggle : si status_system = 1, on met 0, sinon on met 1
            $user->status_system = $user->status_system === 1 ? 0 : 1;
            $user->save();
            
            $status = $user->status_system === 1 ? 'activé' : 'désactivé';
            return $this->sendSuccessResponse("Utilisateur $status", $user->load($this->relations));
        } catch (Exception $e) {
            return $this->sendErrorResponse($e);
        }
    }
}
