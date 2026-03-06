<?php

namespace Asnec\Facturation\App\Services;

use Asnec\Comptabilite\App\Models\Facture;
use Asnec\Comptabilite\App\NumeroFacture\Facades\NumeroFacture;
use Asnec\Facturation\App\Interfaces\IFacturationCalculService;
use Asnec\Facturation\App\Interfaces\IFacturationHistoriqueService;
use Asnec\Facturation\App\Interfaces\IFacturationModificationService;
use Asnec\Facturation\App\Interfaces\IFacturationPrestationService;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;

class FacturationModificationService implements IFacturationModificationService
{
    public function __construct(
        protected IFacturationPrestationService $prestationService,
        protected IFacturationCalculService $calculService,
        protected IFacturationHistoriqueService $historiqueService
    ) {
    }

    public function update(int $id, array $data)
    {
        DB::beginTransaction();

        try {
            $facture = Facture::findOrFail($id);

            $canBeModified = false;

            if ($facture->type === 'facture') {
                $canBeModified = $facture->etat_validation_interne === 'brouillon';
            } else {
                $canBeModified = $facture->etat_validation_interne === 'brouillon'
                    || $facture->statut_envoie_devis === 'en_attente';
            }

            if (!$canBeModified) {
                throw new \Exception(
                    'Cette ' . ($facture->type === 'facture' ? 'facture' : 'devis')
                    . " ne peut pas etre modifiee car elle n'est pas en brouillon ou en attente."
                );
            }

            $updateData = [];
            $allowedFields = [
                'opportunite_id', 'lead_id', 'tiers_id', 'tag',
                'date_proposition', 'date_facture', 'date_echeance', 'duree_validite',
                'mode_reglement_id', 'condition_reglement_id', 'moyen_paiement_id',
                'date_expedition', 'date_livraison', 'taux_assurance',
                'montant_reduction', 'note_public', 'note_privee', 'titre',
                'numero_facture', 'numero_devis',
                'etat_validation_interne', 'statut_envoie_devis', 'etat_validation_externe',
                'statut_envoie_facture', 'etat_paiement',
            ];

            foreach ($allowedFields as $field) {
                if (isset($data[$field])) {
                    $updateData[$field] = $data[$field];
                }
            }

            // Si le tiers change, (ré)calculer le tag à partir des statuts actifs sauf si le frontend a envoyé un tag explicite
            if (isset($updateData['tiers_id']) && $updateData['tiers_id'] !== $facture->tiers_id) {
                $tiers = \Asnec\Crm\App\Models\Tiers::find($updateData['tiers_id']);
                if ($tiers && !isset($updateData['tag'])) {
                    $isFournisseur = $tiers->hasStatutActif('FOURNISSEUR');
                    $isClient = $tiers->hasStatutActif('CLIENT') || $tiers->hasStatutActif('PROSPECT');
                    if ($isFournisseur && !$isClient) {
                        $updateData['tag'] = 'fournisseur';
                    } elseif ($isClient && !$isFournisseur) {
                        $updateData['tag'] = 'client';
                    } elseif ($isFournisseur && $isClient) {
                        $updateData['tag'] = $facture->tag ?? 'client';
                    }
                }
            }

            if ($facture->type === 'facture') {
                $updateData['numero_devis'] = null;
                if (!isset($updateData['numero_facture']) && !$facture->numero_facture) {
                    $updateData['numero_facture'] = NumeroFacture::generateNumeroFacture(false);
                }
            } elseif ($facture->type === 'proforma') {
                $updateData['numero_facture'] = null;
                if (!isset($updateData['numero_devis']) && !$facture->numero_devis) {
                    $updateData['numero_devis'] = NumeroFacture::generateNumeroDevis(false);
                }
            }

            $updateData['updated_by'] = Auth::id();
            $facture->update($updateData);

            if (isset($data['prestations']) && is_array($data['prestations'])) {
                $this->prestationService->validatePrestationsForFacture(
                    $data['prestations'],
                    $facture->tag,
                    $facture->type
                );
                $facture->facture_prestations()->delete();

                foreach ($data['prestations'] as $prestation) {
                    $this->prestationService->addPrestation($facture->id, $prestation);
                }
            }

            $this->calculService->recalculateMontants($facture->id);

            $this->historiqueService->log($facture->id, 'updated', [
                'description' => ucfirst($facture->type) . ' modifie',
            ]);

            DB::commit();

            return $facture->fresh($this->getRelations());
        } catch (\Exception $e) {
            DB::rollBack();
            throw $e;
        }
    }

    public function delete(int $id): bool
    {
        $facture = Facture::findOrFail($id);

        $this->historiqueService->log($id, 'deleted', [
            'description' => ucfirst($facture->type) . ' supprime',
        ]);

        return $facture->delete();
    }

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
