<?php

namespace Asnec\Facturation\App\Services;

use Asnec\Comptabilite\App\Models\Facture;
use Asnec\Comptabilite\App\NumeroFacture\Facades\NumeroFacture;
use Asnec\Facturation\App\Interfaces\IFacturationConversionService;
use Asnec\Facturation\App\Interfaces\IFacturationCreationService;
use Asnec\Facturation\App\Interfaces\IFacturationHistoriqueService;
use Asnec\Facturation\App\Interfaces\IFacturationPrestationService;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;

class FacturationConversionService implements IFacturationConversionService
{
    public function __construct(
        protected IFacturationCreationService $creationService,
        protected IFacturationPrestationService $prestationService,
        protected IFacturationHistoriqueService $historiqueService
    ) {
    }

    public function convertToFacture(int $devisId, array $options = [])
    {
        DB::beginTransaction();

        try {
            $devis = Facture::where('type', 'proforma')
                ->with('facture_prestations')
                ->findOrFail($devisId);

            if (!isset($options['numero_facture']) && !$devis->numero_facture) {
                $options['numero_facture'] = NumeroFacture::generateNumeroFacture(false);
            }

            $factureData = [
                'opportunite_id' => $devis->opportunite_id,
                'lead_id' => $devis->lead_id,
                'tiers_id' => $devis->tiers_id,
                'patient_id' => $devis->patient_id,
                'reception_id' => $devis->reception_id,
                'date_facture' => $options['date_facture'] ?? now()->format('Y-m-d'),
                'date_echeance' => $options['date_echeance'] ?? null,
                'duree_validite' => $devis->duree_validite,
                'mode_reglement_id' => $devis->mode_reglement_id,
                'taux_assurance' => $devis->taux_assurance,
                'montant_reduction' => $devis->montant_reduction,
                'note_public' => $devis->note_public,
                'note_privee' => $devis->note_privee,
                'titre' => $devis->titre,
                'numero_facture' => $options['numero_facture'] ?? $devis->numero_facture,
                'numero_devis' => null,
                'etat_validation_interne' => $options['etat_validation_interne'] ?? 'brouillon',
                'statut_envoie_facture' => 'en_attente',
                'etat_paiement' => 'non_paye',
            ];

            $facture = $this->creationService->create($factureData, 'facture');

            foreach ($devis->facture_prestations as $prestation) {
                $this->prestationService->addPrestation($facture->id, [
                    'prestation_id' => $prestation->prestation_id,
                    'quantity' => $prestation->quantity,
                    'montant_prestation' => $prestation->montant_prestation,
                    'taux_applicable' => $prestation->taux_applicable,
                    'contenu' => $prestation->contenu,
                ]);
            }

            $devis->update([
                'etat_validation_externe' => 'valide_par_client',
                'updated_by' => Auth::id(),
            ]);

            $this->historiqueService->log($devisId, 'converted_to_facture', [
                'description' => 'Devis converti en facture',
                'facture_id' => $facture->id,
            ]);

            $this->historiqueService->log($facture->id, 'created_from_devis', [
                'description' => 'Facture creee a partir du devis',
                'devis_id' => $devisId,
            ]);

            DB::commit();

            return $facture->fresh();
        } catch (\Exception $e) {
            DB::rollBack();
            throw $e;
        }
    }
}
