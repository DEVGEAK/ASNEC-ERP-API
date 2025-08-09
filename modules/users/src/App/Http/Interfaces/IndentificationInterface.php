<?php

namespace Asnec\Users\App\Http\Interfaces;

use App\Http\Requests\StoreAgentRequest;
use App\Http\Requests\StorePersonneRequest;
use App\Http\Requests\UpdateAgentRequest;
use App\Http\Requests\UpdatePersonneRequest;
use Asnec\Users\app\Http\Request\StoreUserRequest;
use Asnec\Users\app\Http\Request\UpdateUserRequest;

interface IndentificationInterface
{
    public function createUser(StorePersonneRequest $personneRequest,
                               StoreAgentRequest $agentRequest,
                               StoreUserRequest $userRequest): \Illuminate\Http\JsonResponse;

    public function updateUser(UpdatePersonneRequest $personneRequest, UpdateAgentRequest $agentRequest,
                               UpdateUserRequest $userRequest, int $id): \Illuminate\Http\JsonResponse;

    public function createUserByAgenId(StoreUserRequest $userRequest, int $id): \Illuminate\Http\JsonResponse;

}
