<?php

namespace Asnec\Raa\App\Services;

use App\Traits\AuthUserTrait;
use Asnec\Facades\ASNEC;
use Asnec\Raa\App\Interfaces\PaiementInterface;
use Asnec\Raa\App\Models\Facture;
use Asnec\Raa\App\Models\FacturePrestation;
use Asnec\Raa\App\Models\Paiement;
use Asnec\Raa\App\Models\PaiementPrestation;
use Asnec\Raa\App\Models\ReductionPrestation;
use Exception;
use Illuminate\Support\Facades\DB;

class PaiementService implements PaiementInterface
{
    use AuthUserTrait;
    /*public function createPaiement(array $paiementData, array $prestations): array
    {
        DB::beginTransaction();
        try {
            // Vérification de la facture
            $facture = Facture::findOrFail($paiementData['facture_id']);

            if ($facture->status === 'payée') {
                throw new Exception('La facture est déjà entièrement payée.');
            }

            // Vérification des prestations
            $prestationIds = collect($prestations)->pluck('id');
            $validPrestationIds = FacturePrestation::where('facture_id', $facture->id)
                ->whereIn('prestation_id', $prestationIds)
                ->pluck('prestation_id')
                ->toArray();

            $invalidPrestationIds = $prestationIds->diff($validPrestationIds);
            if ($invalidPrestationIds->isNotEmpty()) {
                throw new Exception(
                    "Les prestations suivantes ne sont pas associées à la facture ID {$facture->id}: " . $invalidPrestationIds->implode(', ')
                );
            }

            // Création du paiement
            $paiement = new Paiement();
            $paiement->facture_id = $facture->id;
            $paiement->mode = $paiementData['mode'];
            $paiement->date_paiement = $paiementData['date_paiement'] ?? now();
            $paiement->created_by = $this->getAuthenticatedUserId();

            // Gestion des prestations payées
            $totalMontantPaye = 0;

            foreach ($prestations as $prestation) {
                // Vérification et récupération de la réduction
                $reduction = ReductionPrestation::where('prestation_id', $prestation['id'])
                    ->whereHas('reduction', function ($query) use ($facture) {
                        $query->where('facture_id', $facture->id);
                    })
                    ->first();

                $montantReduction = $reduction ? $reduction->montant_reduction : 0;
                $montantPrestation = $prestation['montant'] - $montantReduction;

                // Création de la relation paiement_prestation
                $paiementPrestation = new PaiementPrestation();
                $paiementPrestation->paiement_id = $paiement->id;
                $paiementPrestation->prestation_id = $prestation['id'];
                $paiementPrestation->quantity = $prestation['quantity'];
                $paiementPrestation->montant_paye = $montantPrestation;
                $paiementPrestation->save();

                $totalMontantPaye += $montantPrestation;
            }

            // Mise à jour de la facture
            $facture->montant_paye += $totalMontantPaye;
            $facture->montant_restant = max($facture->montant_total - $facture->montant_paye, 0);

            // Déterminer le type de paiement automatiquement
            if ($facture->montant_paye >= $facture->montant_total) {
                $paiement->type = 'total';
                $facture->status = 'payée';
            } else {
                $paiement->type = 'partiel';
                $facture->status = 'partielle';
            }

            $facture->save();

            $paiement->save();

            DB::commit();

            return [
                'paiement' => $paiement,
                'facture' => $facture,
            ];
        } catch (Exception $e) {
            DB::rollBack();
            throw $e;
        }
    }*/
    public function createPaiement(array $paiementData, array $prestations): array
    {
        DB::beginTransaction();
        try {
            // Vérification de la facture
            $facture = Facture::findOrFail($paiementData['facture_id']);

            if ($facture->status === 'payée') {
                throw new Exception('La facture est déjà entièrement payée.');
            }

            // Vérification des prestations
            $prestationIds = collect($prestations)->pluck('id');
            $validPrestationIds = FacturePrestation::where('facture_id', $facture->id)
                ->whereIn('prestation_id', $prestationIds)
                ->pluck('prestation_id')
                ->toArray();

            $invalidPrestationIds = $prestationIds->diff($validPrestationIds);
            if ($invalidPrestationIds->isNotEmpty()) {
                throw new Exception(
                    "Les prestations suivantes ne sont pas associées à la facture ID {$facture->id}: " . $invalidPrestationIds->implode(', ')
                );
            }

            // Création du paiement
            $paiement = new Paiement();
            $paiement->facture_id = $facture->id;
            //$paiement->ref = ASNEC::generateTicketNumber();;
            $paiement->mode = $paiementData['mode'];
            $paiement->date_paiement = $paiementData['date_paiement'] ?? now();
            $paiement->created_by = $this->getAuthenticatedUserId();
            $paiement->type = 'partiel'; // Type par défaut

            // Sauvegarder le paiement pour obtenir son ID
            $paiement->save();

            // Gestion des prestations payées
            $totalMontantPaye = 0;

            foreach ($prestations as $prestation) {
                // Vérification et récupération de la réduction
                $reduction = ReductionPrestation::where('prestation_id', $prestation['id'])
                    ->whereHas('reduction', function ($query) use ($facture) {
                        $query->where('facture_id', $facture->id);
                    })
                    ->first();

                $montantReduction = $reduction ? $reduction->montant_reduction : 0;
                $montantPrestation = ($prestation['montant'] - $montantReduction) * $prestation['quantity'];

                // Création de la relation paiement_prestation
                $paiementPrestation = new PaiementPrestation();
                $paiementPrestation->paiement_id = $paiement->id;
                $paiementPrestation->prestation_id = $prestation['id'];
                $paiementPrestation->quantity = $prestation['quantity'];
                $paiementPrestation->montant_paye = $montantPrestation;
                $paiementPrestation->save();

                $totalMontantPaye += $montantPrestation;
            }

            // Mise à jour de la facture
            $facture->montant_paye += $totalMontantPaye;
            $facture->montant_restant = max($facture->montant_a_payer - $facture->montant_paye, 0);

            // Déterminer le type de paiement automatiquement
            if ($facture->montant_paye >= $facture->montant_a_payer) {
                $paiement->type = 'total';
                $facture->status = 'payée';
            } else {
                $facture->status = 'partielle';
            }

            $facture->save();
            $paiement->save();

            DB::commit();

            return [
                'paiement' => $paiement,
                'facture' => $facture,
            ];
        } catch (Exception $e) {
            DB::rollBack();
            throw $e;
        }
    }
}
