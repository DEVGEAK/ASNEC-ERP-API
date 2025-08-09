<?php

namespace Asnec\Users\App\Http\Controllers\identification;

use App\Http\Controllers\ApiResponse;
use App\Http\Requests\StoreAgentRequest;
use App\Http\Requests\StorePersonneRequest;
use App\Http\Requests\UpdateAgentRequest;
use App\Http\Requests\UpdatePersonneRequest;
use App\Models\Personne;
use Asnec\Users\App\Http\Interfaces\IndentificationInterface;
use Asnec\Users\App\Http\Request\StoreUserRequest;
use Asnec\Users\App\Http\Request\UpdateUserRequest;
use Asnec\Users\App\Models\User;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;

class IdentificationUserController extends ApiResponse implements IndentificationInterface
{
    public function createUser(StorePersonneRequest $personneRequest,
                               StoreAgentRequest $agentRequest,
                               StoreUserRequest $userRequest): \Illuminate\Http\JsonResponse
    {
        DB::beginTransaction();
        try {
            // Création de la personne
            $personne = Personne::create([
                ...$personneRequest->validated(),
                "created_by" => Auth::check() ? Auth::user()->id : null
            ]);

            // Création de l'agent
            $agentData = collect($agentRequest->validated())->except('departments')->toArray();
            $agent = $personne->agent()->create([
                ...$agentData,
                "created_by" => Auth::check() ? Auth::user()->id : null
            ]);

            // Préparation des données utilisateur (EXCLURE roles et groups)
            $userData = collect($userRequest->validated())
                ->except(['roles', 'groups'])
                ->toArray();
            
            $userData['password'] = Hash::make($userRequest->input("password"));
            
            if ($userRequest->has('pin')) {
                $userData['pin'] = Hash::make($userRequest->input("pin"));
            }
            
            $userData['created_by'] = Auth::check() ? Auth::user()->id : null;

            // Création de l'utilisateur
            $user = $agent->user()->create($userData);

            // Attachement des rôles
            if ($userRequest->has("roles")) {
                $user->roles()->attach($userRequest->input("roles"));
            }

            // Attachement des groupes
            if ($userRequest->has("groups")) {
                $user->groups()->attach($userRequest->input("groups"));
            }

            // Attachement des départements avec les dates
            if ($agentRequest->has("departments")) {
                $departmentsToAttach = collect($agentRequest->input("departments"))->mapWithKeys(function ($department) {
                    return [$department['id'] => [
                        'start_date' => $department['start_date'],
                        'end_date' => $department['end_date']
                    ]];
                })->toArray();

                $agent->departments()->attach($departmentsToAttach);
            }

            DB::commit();

            return $this->sendSuccessResponse(
                "L'utilisateur a été créé avec succès",
                $user->load("agent.personne", "agent.departments", "roles", "groups"),
                201
            );
        } catch (\Exception $e) {
            DB::rollBack();
            return $this->sendExceptionResponse($e);
        }
    }

    public function updateUser(UpdatePersonneRequest $personneRequest, UpdateAgentRequest $agentRequest,
                           UpdateUserRequest $userRequest, int $id): \Illuminate\Http\JsonResponse
    {
        DB::beginTransaction();
        try {
            $user = User::with(['agent.personne', 'agent.departments', 'roles', 'groups'])->find($id);
            if (!$user) {
                return $this->sendErrorResponse("Utilisateur non trouvé", null, 404);
            }

            // Préparation des données utilisateur (EXCLURE roles et groups)
            $userData = collect($userRequest->validated())
                ->except(['roles', 'groups'])
                ->toArray();
                
            // Gestion du mot de passe - seulement si fourni
            if ($userRequest->has('password') && !empty($userRequest->input('password'))) {
                $userData['password'] = Hash::make($userRequest->input("password"));
            }
            
            // Gestion du PIN - seulement si fourni
            if ($userRequest->has('pin') && !empty($userRequest->input('pin'))) {
                $userData['pin'] = Hash::make($userRequest->input("pin"));
            }
            
            $userData['updated_by'] = Auth::check() ? Auth::user()->id : null;

            // Mise à jour de l'utilisateur
            $user->update($userData);

            // Mise à jour de l'agent (vérifier qu'il existe)
            if ($user->agent) {
                $agentData = collect($agentRequest->validated())->except('departments')->toArray();
                $user->agent->update([
                    ...$agentData,
                    "updated_by" => Auth::check() ? Auth::user()->id : null
                ]);

                // Mise à jour de la personne (vérifier qu'elle existe)
                if ($user->agent->personne) {
                    $user->agent->personne->update([
                        ...$personneRequest->validated(),
                        "updated_by" => Auth::check() ? Auth::user()->id : null
                    ]);
                }
            }

            // Synchronisation des rôles
            if ($userRequest->has("roles")) {
                $roles = $userRequest->input("roles");
                if (is_array($roles)) {
                    $user->roles()->sync($roles);
                } else {
                    // Si pas de rôles, détacher tous les rôles existants
                    $user->roles()->sync([]);
                }
            }

            // Synchronisation des groupes
            if ($userRequest->has("groups")) {
                $groups = $userRequest->input("groups");
                if (is_array($groups)) {
                    $user->groups()->sync($groups);
                } else {
                    // Si pas de groupes, détacher tous les groupes existants
                    $user->groups()->sync([]);
                }
            }

            // Synchronisation des départements avec les dates
            if ($agentRequest->has("departments") && $user->agent) {
                $departments = $agentRequest->input("departments");
                if (is_array($departments) && !empty($departments)) {
                    $departmentsToSync = collect($departments)->mapWithKeys(function ($department) {
                        return [$department['id'] => [
                            'start_date' => $department['start_date'],
                            'end_date' => $department['end_date'] ?? null
                        ]];
                    })->toArray();

                    $user->agent->departments()->sync($departmentsToSync);
                } else {
                    // Si pas de départements, détacher tous les départements existants
                    $user->agent->departments()->sync([]);
                }
            }

            DB::commit();

            // Recharger les relations pour la réponse
            $user->load([
                "agent.personne", 
                "agent.departments.category", 
                "agent.departments.type", 
                "roles.permissions", 
                "groups"
            ]);

            return $this->sendSuccessResponse(
                "L'utilisateur a été modifié avec succès",
                $user,
                200
            );
        } catch (\Exception $e) {
            DB::rollBack();
            return $this->sendExceptionResponse($e);
        }
    }

    public function createUserByAgenId(StoreUserRequest $userRequest, int $id): \Illuminate\Http\JsonResponse
    {
        DB::beginTransaction();
        try {
            // Préparation des données utilisateur (EXCLURE roles et groups)
            $userData = collect($userRequest->validated())
                ->except(['roles', 'groups'])
                ->toArray();

            $userData['agent_id'] = $id;

            if ($userRequest->has('password')) {
                $userData['password'] = Hash::make($userRequest->input("password"));
            }
            if ($userRequest->has('pin')) {
                $userData['pin'] = Hash::make($userRequest->input("pin"));
            }
            $userData['created_by'] = Auth::check() ? Auth::user()->id : null;

            $user = User::create($userData);

            // Attachement des rôles et groupes après création
            if ($userRequest->has("roles")) {
                $user->roles()->attach($userRequest->input("roles"));
            }
            if ($userRequest->has("groups")) {
                $user->groups()->attach($userRequest->input("groups"));
            }

            DB::commit();

            return $this->sendSuccessResponse(
                "L'utilisateur a été créé avec succès",
                $user->load("agent.personne", "roles", "groups"),
                201
            );
        } catch (\Exception $e) {
            DB::rollBack();
            return $this->sendExceptionResponse($e);
        }
    }
}