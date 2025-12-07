<?php

namespace Asnec\Comptabilite\App\Services\Facture;

use Asnec\Comptabilite\App\Interfaces\Facture\IFactureConversionService;
use Asnec\Comptabilite\App\Interfaces\Facture\IFactureCreationService;
use Asnec\Comptabilite\App\Interfaces\Facture\IFacturePrestationService;
use Asnec\Comptabilite\App\Interfaces\Facture\IFactureHistoriqueService;
use Asnec\Comptabilite\App\Models\Facture;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Auth;

class FactureConversionService implements IFactureConversionService
{
    protected IFactureCreationService $creationService;
    protected IFacturePrestationService $prestationService;
    protected IFactureHistoriqueService $historiqueService;

    public function __construct(
        IFactureCreationService $creationService,
        IFacturePrestationService $prestationService,
        IFactureHistoriqueService $historiqueService
    ) {
        $this->creationService = $creationService;
        $this->prestationService = $prestationService;
        $this->historiqueService = $historiqueService;
    }

    /**
     * Convertir un devis en facture définitive
     */
    public function convertToFacture(int $devisId, array $options = [])
    {
        DB::beginTransaction();
        try {
            $devis = Facture::where('type', 'proforma')
                ->with('facture_prestations')
                ->findOrFail($devisId);

            // Générer un numéro de facture si non fourni
            if (!isset($options['numero_facture']) && !$devis->numero_facture) {
                $options['numero_facture'] = $this->generateFactureNumber();
            }

            // Préparer les données pour la nouvelle facture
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
                'etat_validation_interne' => $options['etat_validation_interne'] ?? 'brouillon',
                'statut_envoie_facture' => 'en_attente',
                'etat_paiement' => 'non_paye',
            ];

            // Créer la nouvelle facture
            $facture = $this->creationService->create($factureData, 'facture');

            // Copier les prestations
            foreach ($devis->facture_prestations as $prestation) {
                $this->prestationService->addPrestation($facture->id, [
                    'prestation_id' => $prestation->prestation_id,
                    'quantity' => $prestation->quantity,
                    'montant_prestation' => $prestation->montant_prestation,
                    'taux_applicable' => $prestation->taux_applicable,
                    'contenu' => $prestation->contenu,
                ]);
            }

            // Mettre à jour le devis pour indiquer qu'il a été converti
            $devis->update([
                'etat_validation_externe' => 'valide_par_client', // Le devis est considéré comme accepté
                'updated_by' => Auth::id()
            ]);

            // Logger dans l'historique
            $this->historiqueService->log($devisId, 'converted_to_facture', [
                'description' => 'Devis converti en facture',
                'facture_id' => $facture->id,
            ]);

            $this->historiqueService->log($facture->id, 'created_from_devis', [
                'description' => 'Facture créée à partir du devis',
                'devis_id' => $devisId,
            ]);

            DB::commit();
            return $facture->fresh();
        } catch (\Exception $e) {
            DB::rollBack();
            throw $e;
        }
    }

    /**
     * Générer un numéro de facture unique
     */
    private function generateFactureNumber(): string
    {
        $prefix = 'FAC-';
        $year = date('Y');
        $lastFacture = Facture::where('numero_facture', 'like', $prefix . $year . '%')
            ->orderBy('numero_facture', 'desc')
            ->first();

        if ($lastFacture && preg_match('/' . $prefix . $year . '-(\d+)/', $lastFacture->numero_facture, $matches)) {
            $nextNumber = intval($matches[1]) + 1;
        } else {
            $nextNumber = 1;
        }

        return $prefix . $year . '-' . str_pad($nextNumber, 4, '0', STR_PAD_LEFT);
    }
}

