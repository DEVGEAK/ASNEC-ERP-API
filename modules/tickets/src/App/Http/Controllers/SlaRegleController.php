<?php

namespace Asnec\Tickets\App\Http\Controllers;

use App\Http\Controllers\ApiResponse;
use Asnec\Tickets\App\Models\SlaRegle;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class SlaRegleController extends ApiResponse
{
    use \App\Traits\AuthUserTrait;

    public function index(): JsonResponse
    {
        try {
            $regles = SlaRegle::orderByRaw("FIELD(priorite,'critique','haute','normale','basse')")->get();
            return $this->sendSuccessResponse('Règles SLA', $regles);
        } catch (\Exception $e) {
            return $this->sendExceptionResponse($e);
        }
    }

    public function store(Request $request): JsonResponse
    {
        $data = $request->validate([
            'nom'              => 'required|string|max:100',
            'priorite'         => 'required|in:critique,haute,normale,basse',
            'delai_reponse'    => 'required|integer|min:0',
            'delai_resolution' => 'required|integer|min:1',
            'actif'            => 'boolean',
        ]);

        try {
            $regle = SlaRegle::create($data);
            return $this->sendSuccessResponse('Règle SLA créée', $regle);
        } catch (\Exception $e) {
            return $this->sendExceptionResponse($e);
        }
    }

    public function update(Request $request, int $id): JsonResponse
    {
        $data = $request->validate([
            'nom'              => 'sometimes|string|max:100',
            'priorite'         => 'sometimes|in:critique,haute,normale,basse',
            'delai_reponse'    => 'sometimes|integer|min:0',
            'delai_resolution' => 'sometimes|integer|min:1',
            'actif'            => 'sometimes|boolean',
        ]);

        try {
            $regle = SlaRegle::findOrFail($id);
            $regle->update($data);
            return $this->sendSuccessResponse('Règle SLA mise à jour', $regle);
        } catch (\Exception $e) {
            return $this->sendExceptionResponse($e);
        }
    }

    public function destroy(int $id): JsonResponse
    {
        try {
            SlaRegle::findOrFail($id)->delete();
            return $this->sendSuccessResponse('Règle SLA supprimée');
        } catch (\Exception $e) {
            return $this->sendExceptionResponse($e);
        }
    }
}
