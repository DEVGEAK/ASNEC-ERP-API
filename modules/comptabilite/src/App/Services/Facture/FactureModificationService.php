<?php

namespace Asnec\Comptabilite\App\Services\Facture;

use Asnec\Comptabilite\App\Interfaces\Facture\IFactureModificationService;
use Asnec\Comptabilite\App\Interfaces\Facture\IFacturePrestationService;
use Asnec\Comptabilite\App\Interfaces\Facture\IFactureCalculService;
use Asnec\Comptabilite\App\Interfaces\Facture\IFactureHistoriqueService;
use Asnec\Comptabilite\App\Models\Facture;
use Asnec\Comptabilite\App\NumeroFacture\Facades\NumeroFacture;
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
     * Seules les factures en brouillon ou en attente peuvent être modifiées
     */
    public function update(int $id, array $data)
    {
        DB::beginTransaction();
        try {
            $facture = Facture::findOrFail($id);

            // Vérifier que la facture peut être modifiée (brouillon ou en attente)
            $canBeModified = false;
            
            if ($facture->type === 'facture') {
                // Pour les factures : brouillon OU statut_envoie_facture = en_attente
                $canBeModified = $facture->etat_validation_interne === 'brouillon';
            } else {
                // Pour les devis : brouillon OU statut_envoie_devis = en_attente
                $canBeModified = $facture->etat_validation_interne === 'brouillon' 
                    || $facture->statut_envoie_devis === 'en_attente';
            }

            if (!$canBeModified) {
                throw new \Exception(
                    'Cette ' . ($facture->type === 'facture' ? 'facture' : 'devis') . 
                    ' ne peut pas être modifiée car elle n\'est pas en brouillon ou en attente.'
                );
            }

            // Mettre à jour les informations de base
            $updateData = [];
            $allowedFields = [
                'opportunite_id', 'lead_id', 'tiers_id', 'patient_id', 'reception_id',
                'date_proposition', 'date_facture', 'date_echeance', 'duree_validite', 
                'mode_reglement_id', 'condition_reglement_id', 'moyen_paiement_id',
                'date_expedition', 'date_livraison', 'taux_assurance',
                'montant_reduction', 'note_public', 'note_privee', 'titre', 
                'numero_facture', 'numero_devis',
                'etat_validation_interne', 'statut_envoie_devis', 'etat_validation_externe',
                'statut_envoie_facture', 'etat_paiement'
            ];

            foreach ($allowedFields as $field) {
                if (isset($data[$field])) {
                    $updateData[$field] = $data[$field];
                }
            }

            // Si le tiers_id change, mettre à jour automatiquement le tag
            if (isset($updateData['tiers_id']) && $updateData['tiers_id'] !== $facture->tiers_id) {
                $tiers = \Asnec\Crm\App\Models\Tiers::find($updateData['tiers_id']);
                if ($tiers) {
                    $updateData['tag'] = in_array($tiers->type, ['CLIENT', 'PROSPECT']) ? 'client' : 'fournisseur';
                }
            }

            // S'assurer que les numéros sont cohérents avec le type
            if ($facture->type === 'facture') {
                // Pour les factures : numero_facture doit être défini, numero_devis doit être null
                $updateData['numero_devis'] = null;
                // Si numero_facture n'est pas fourni et qu'il n'existe pas encore, le générer
                // Passer false pour utiliser la transaction existante
                if (!isset($updateData['numero_facture']) && !$facture->numero_facture) {
                    $updateData['numero_facture'] = NumeroFacture::generateNumeroFacture(false);
                }
            } elseif ($facture->type === 'proforma') {
                // Pour les devis : numero_devis doit être défini, numero_facture doit être null
                $updateData['numero_facture'] = null;
                // Si numero_devis n'est pas fourni et qu'il n'existe pas encore, le générer
                // Passer false pour utiliser la transaction existante
                if (!isset($updateData['numero_devis']) && !$facture->numero_devis) {
                    $updateData['numero_devis'] = NumeroFacture::generateNumeroDevis(false);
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
            'tiers.ville.pays',
            'tiers.contactPrincipal',
            'tiers.contacts',
            'facture_prestations.prestation.current_tarification',
            'facture_prestations.prestation.categoriePrestation.compteAchatPlanComptable',
            'facture_prestations.compteComptable',
            'facture_prestations.taxes.taxe',
            'facture_prestations.taxes.enfantsTaxes.taxe',
            'modeReglement',
            'conditionReglement',
            'moyenPaiement',
            'createdBy',
            'updatedBy',
        ];
    }
}

