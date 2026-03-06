<?php

namespace Asnec\Comptabilite\App\Http\Controllers\Facture;

use App\Http\Controllers\ApiResponse;
use Asnec\Comptabilite\App\Interfaces\Facture\IFactureService;
use Asnec\Comptabilite\App\Http\Requests\Facture\FactureCreationRequest;

class FactureCreationController extends ApiResponse
{
    protected IFactureService $factureService;

    public function __construct(IFactureService $factureService)
    {
        $this->factureService = $factureService;
    }

    /**
     * Créer une nouvelle facture ou devis
     */
    public function store(FactureCreationRequest $request): \Illuminate\Http\JsonResponse
    {
        try {
            $data = $request->validated();

            // Le tag est défini par le frontend selon la page (client / fournisseur) : priorité à la requête
            $data['tag'] = $request->input('tag') ?? $data['tag'] ?? null;

            // Log pour déboguer les taxes et le tag
            \Log::info('FactureCreationController: Received data', [
                'tag' => $data['tag'] ?? null,
                'tiers_id' => $data['tiers_id'] ?? null,
                'has_prestations' => isset($data['prestations']),
                'prestations_count' => isset($data['prestations']) ? count($data['prestations']) : 0,
                'prestations_with_taxes' => isset($data['prestations']) ? array_map(function($p) {
                    return [
                        'prestation_id' => $p['prestation_id'] ?? null,
                        'has_taxes' => isset($p['taxes']) && !empty($p['taxes']),
                        'taxes_count' => isset($p['taxes']) ? count($p['taxes']) : 0
                    ];
                }, $data['prestations']) : []
            ]);
            
            // Le service gère automatiquement les statuts par défaut (brouillon)
            $facture = $this->factureService->create($data);
            
            // Recharger la facture avec toutes ses relations
            $facture = $this->factureService->get($facture->id);
            
            return $this->sendSuccessResponse("Document créé avec succès", $facture);
        } catch (\Exception $e) {
            return $this->sendExceptionResponse($e);
        }
    }

    /**
     * Dupliquer un document existant
     */
    public function duplicate(FactureCreationRequest $request, int $id): \Illuminate\Http\JsonResponse
    {
        try {
            $overrides = $request->validated();
            
            $facture = $this->factureService->duplicate($id, $overrides);
            
            // Recharger la facture avec toutes ses relations
            $facture = $this->factureService->get($facture->id);
            
            return $this->sendSuccessResponse("Document dupliqué avec succès", $facture);
        } catch (\Exception $e) {
            return $this->sendExceptionResponse($e);
        }
    }
}

