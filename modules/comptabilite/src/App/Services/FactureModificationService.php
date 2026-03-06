<?php

namespace Asnec\Comptabilite\App\Services\Facture;

use Asnec\Comptabilite\App\Interfaces\Facture\IFactureModificationService;
use Asnec\Comptabilite\App\Interfaces\Facture\IFacturePrestationService;
use Asnec\Comptabilite\App\Interfaces\Facture\IFactureCalculService;
use Asnec\Comptabilite\App\Interfaces\Facture\IFactureHistoriqueService;
use Asnec\Comptabilite\App\Models\Facture;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Auth;

class FactureModificationService implements IFactureModificationService
{
    protected IFacturePrestationService $prestationService;
    protected IFactureCalculService $calculService;
    protected IFactureHistoriqueService $historiqueService;

    public function __construct(
        IFacturePrestationService $prestationService,
        IFactureCalculService $calculService,
        IFactureHistoriqueService $historiqueService
    ) {
        $this->prestationService = $prestationService;
        $this->calculService = $calculService;
        $this->historiqueService = $historiqueService;
    }

    /**
     * Mettre à jour un document existant
     */
    public function update(int $id, array $data)
    {
        DB::beginTransaction();
        try {
            $facture = Facture::findOrFail($id);

            // Mettre à jour les informations de base
            $updateData = [];
            $allowedFields = [
                'opportunite_id', 'lead_id', 'tiers_id', 'patient_id', 'reception_id',
                'date_proposition', 'date_facture', 'duree_validite', 'mode_reglement_id',
                'condition_reglement_id', 'moyen_paiement_id',
                'date_expedition', 'date_livraison', 'taux_assurance',
                'montant_reduction', 'note_public', 'note_privee', 'titre',
                'etat_validation_interne', 'statut_envoie_devis', 'etat_validation_externe',
                'statut_envoie_facture', 'etat_paiement'
            ];

            foreach ($allowedFields as $field) {
                if (isset($data[$field])) {
                    $updateData[$field] = $data[$field];
                }
            }

            $updateData['updated_by'] = Auth::id();
            $facture->update($updateData);

            // Mettre à jour les prestations si fournies
            if (isset($data['prestations']) && is_array($data['prestations'])) {
                // Supprimer les anciennes prestations
                $facture->facture_prestations()->delete();

                // Ajouter les nouvelles prestations
                foreach ($data['prestations'] as $prestation) {
                    $this->prestationService->addPrestation($facture->id, $prestation);
                }
            }

            // Recalculer les montants
            $this->calculService->recalculateMontants($facture->id);

            // Logger dans l'historique
            $this->historiqueService->log($facture->id, 'updated', [
                'description' => ucfirst($facture->type) . ' modifié',
            ]);

            DB::commit();
            return $facture->fresh($this->getRelations());
        } catch (\Exception $e) {
            DB::rollBack();
            throw $e;
        }
    }

    /**
     * Supprimer un document (soft delete)
     */
    public function delete(int $id): bool
    {
        $facture = Facture::findOrFail($id);
        
        // Logger avant suppression
        $this->historiqueService->log($id, 'deleted', [
            'description' => ucfirst($facture->type) . ' supprimé',
        ]);

        return $facture->delete();
    }

    /**
     * Relations par défaut
     */
    private function getRelations(): array
    {
        return [
            'opportunite',
            'lead',
            'tiers',
            'facture_prestations.prestation',
            'modeReglement',
            'createdBy.agent.personne',
            'updatedBy.agent.personne',
        ];
    }
}

