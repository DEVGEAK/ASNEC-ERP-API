<?php

namespace Asnec\Comptabilite\App\Http\Controllers;

use App\Http\Controllers\ApiResponse;
use Asnec\Comptabilite\App\Services\PisteAuditService;
use Illuminate\Http\Request;
use Illuminate\Http\JsonResponse;

class PisteAuditController extends ApiResponse
{
    public function __construct(private PisteAuditService $service) {}

    /**
     * GET /api/v1/comptabilite/piste-audit
     * Params: entreprise_id, date_debut, date_fin, source?, utilisateur?, per_page?, page?
     */
    public function generer(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'entreprise_id' => 'required|integer|exists:entreprises,id',
            'date_debut'    => 'required|date',
            'date_fin'      => 'required|date|after_or_equal:date_debut',
            'source'        => 'nullable|string',
            'utilisateur'   => 'nullable|string',
            'per_page'      => 'nullable|integer|min:10|max:200',
            'page'          => 'nullable|integer|min:1',
        ]);

        try {
            $result = $this->service->generer(
                $validated['entreprise_id'],
                $validated['date_debut'],
                $validated['date_fin'],
                $validated
            );
            return $this->sendSuccessResponse('Piste d\'audit générée', $result);
        } catch (\Exception $e) {
            return $this->sendExceptionResponse($e);
        }
    }
}
