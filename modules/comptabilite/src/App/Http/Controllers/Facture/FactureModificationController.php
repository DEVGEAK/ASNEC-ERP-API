<?php

namespace Asnec\Comptabilite\App\Http\Controllers\Facture;

use App\Http\Controllers\ApiResponse;
use Asnec\Comptabilite\App\Interfaces\Facture\IFactureService;
use Asnec\Comptabilite\App\Http\Requests\Facture\FactureModificationRequest;

class FactureModificationController extends ApiResponse
{
    protected IFactureService $factureService;

    public function __construct(IFactureService $factureService)
    {
        $this->factureService = $factureService;
    }

    /**
     * Mettre à jour un document
     */
    public function update(FactureModificationRequest $request, int $id): \Illuminate\Http\JsonResponse
    {
        try {
            $data = $request->validated();
            $data['tag'] = $request->input('tag') ?? $data['tag'] ?? null;

            \Log::info('FactureModificationController: update called', [
                'facture_id' => $id,
                'data_keys' => array_keys($data),
                'has_prestations' => isset($data['prestations']),
                'prestations_count' => isset($data['prestations']) ? count($data['prestations']) : 0
            ]);
            
            $facture = $this->factureService->update($id, $data);
            
            // Recharger la facture avec toutes ses relations
            $facture = $this->factureService->get($facture->id);
            
            \Log::info('FactureModificationController: update completed', [
                'facture_id' => $facture->id,
                'prestations_count' => $facture->facture_prestations ? $facture->facture_prestations->count() : 0
            ]);
            
            return $this->sendSuccessResponse("Document mis à jour avec succès", $facture);
        } catch (\Exception $e) {
            \Log::error('FactureModificationController: update error', [
                'facture_id' => $id,
                'error' => $e->getMessage(),
                'trace' => $e->getTraceAsString()
            ]);
            return $this->sendExceptionResponse($e);
        }
    }

    /**
     * Supprimer un document (soft delete)
     */
    public function destroy(int $id): \Illuminate\Http\JsonResponse
    {
        try {
            $this->factureService->delete($id);
            
            return $this->sendSuccessResponse("Document supprimé avec succès", null);
        } catch (\Exception $e) {
            return $this->sendExceptionResponse($e);
        }
    }
}

