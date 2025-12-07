<?php

namespace Asnec\Comptabilite\App\Services\Facture;

use Asnec\Comptabilite\App\Interfaces\Facture\IFacturePrestationService;
use Asnec\Comptabilite\App\Interfaces\Facture\IFactureCalculService;
use Asnec\Comptabilite\App\Models\Facture;
use Asnec\Comptabilite\App\Models\FacturePrestation;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Auth;

class FacturePrestationService implements IFacturePrestationService
{
    protected IFactureCalculService $calculService;

    public function __construct(IFactureCalculService $calculService)
    {
        $this->calculService = $calculService;
    }

    /**
     * Ajouter une prestation à un document
     */
    public function addPrestation(int $factureId, array $prestationData)
    {
        DB::beginTransaction();
        try {
            $facture = Facture::findOrFail($factureId);

            $prestation = FacturePrestation::create([
                'facture_id' => $factureId,
                'prestation_id' => $prestationData['prestation_id'],
                'quantity' => $prestationData['quantity'] ?? 1,
                'montant_prestation' => $prestationData['montant_prestation'] ?? 0,
                'taux_applicable' => $prestationData['taux_applicable'] ?? null,
                'contenu' => $prestationData['contenu'] ?? null,
                'created_by' => Auth::id()
            ]);

            // Recalculer les montants
            $this->calculService->recalculateMontants($factureId);

            DB::commit();
            return $prestation->load('prestation');
        } catch (\Exception $e) {
            DB::rollBack();
            throw $e;
        }
    }

    /**
     * Mettre à jour une prestation
     */
    public function updatePrestation(int $prestationId, array $data)
    {
        DB::beginTransaction();
        try {
            $prestation = FacturePrestation::findOrFail($prestationId);
            $factureId = $prestation->facture_id;

            $updateData = [];
            $allowedFields = ['prestation_id', 'quantity', 'montant_prestation', 'taux_applicable', 'contenu'];
            foreach ($allowedFields as $field) {
                if (isset($data[$field])) {
                    $updateData[$field] = $data[$field];
                }
            }

            $prestation->update($updateData);

            // Recalculer les montants
            $this->calculService->recalculateMontants($factureId);

            DB::commit();
            return $prestation->fresh('prestation');
        } catch (\Exception $e) {
            DB::rollBack();
            throw $e;
        }
    }

    /**
     * Supprimer une prestation
     */
    public function removePrestation(int $prestationId): bool
    {
        DB::beginTransaction();
        try {
            $prestation = FacturePrestation::findOrFail($prestationId);
            $factureId = $prestation->facture_id;
            $prestation->delete();

            // Recalculer les montants
            $this->calculService->recalculateMontants($factureId);

            DB::commit();
            return true;
        } catch (\Exception $e) {
            DB::rollBack();
            throw $e;
        }
    }
}

