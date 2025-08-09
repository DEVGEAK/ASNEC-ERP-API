<?php

namespace Asnec\Raa\App\Services;

use App\Traits\AuthUserTrait;
use Asnec\Raa\App\Interfaces\ReductionInterface;
use Asnec\Raa\App\Models\Facture;
use Asnec\Raa\App\Models\FacturePrestation;
use Asnec\Raa\App\Models\Reduction;
use Asnec\Raa\App\Models\ReductionPrestation;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

class ReductionService implements ReductionInterface
{
    use AuthUserTrait;
    public array $relations = [
        "facture"=>[
            "patient"=>[
                "personne",
                "current_type"=>[
                    "assurances"=>[
                        "department",
                        "assurance_prestations.prestation"
                    ]
                ]
            ],
            "facture_prestations.prestation.current_tarification",
            "prestations.current_tarification",
            "reception",
            "paiments.paiementPrestations.prestation"
        ],
        "reduction_prestations",
    ];

        public function getAllReductions(int $id = null)
        {
            try {
                $data = Reduction::with($this->relations);
                if ($id) {
                    return $data->findOrFail($id);
                }
                return $data->get();
            }catch (\Exception $e){
                throw $e;
            }
        }

    /**
     * @param array $reduction
     * @param array $prestations
     * @return array
     */
    public function createReduction(array $reduction, array $prestations): array
    {
        DB::beginTransaction();
        try {
            // Vérifier que toutes les prestations appartiennent à la facture
            $factureId = $reduction['facture_id'];
            $prestationIds = collect($prestations)->pluck('id');

            $validPrestationIds = FacturePrestation::where('facture_id', $factureId)
                ->whereIn('prestation_id', $prestationIds)
                ->pluck('prestation_id')
                ->toArray();

            $invalidPrestationIds = $prestationIds->diff($validPrestationIds);
            if ($invalidPrestationIds->isNotEmpty()) {
                throw new \Exception(
                    "Les prestations suivantes ne sont pas associées à la facture ID {$factureId}: " . $invalidPrestationIds->implode(', ')
                );
            }

            // Créer la réduction
            $newReduction = new Reduction();
            $newReduction->facture_id = $factureId;
            $newReduction->created_by = $this->getAuthenticatedUserId();
            $newReduction->save();

            // Ajouter les réductions des prestations
            foreach ($prestations as $prestation) {
                $prestationReduction = new ReductionPrestation();
                $prestationReduction->reduction_id = $newReduction->id;
                $prestationReduction->prestation_id = $prestation['id'];
                $prestationReduction->montant_reduction = $prestation['montant_reduction'];
                $prestationReduction->created_by = $this->getAuthenticatedUserId();
                $prestationReduction->save();
            }

            DB::commit();
            return [$newReduction];
        } catch (\Exception $e) {
            DB::rollBack();
            throw $e;
        }
    }


    /**
     * @param int $id
     * @param array $reduction
     * @param array $prestations
     * @return array
     */
    public function updateReduction(int $id, array $reduction, array $prestations): array
    {
        DB::beginTransaction();
        try {
            $existingReduction = Reduction::findOrFail($id);

            // Mettre à jour les informations de la réduction
            $existingReduction->facture_id = $reduction['facture_id'];
            $existingReduction->updated_by = auth()->id();
            $existingReduction->save();

            // Vérifier que toutes les prestations appartiennent à la facture
            $factureId = $reduction['facture_id'];
            $prestationIds = collect($prestations)->pluck('id');

            $validPrestationIds = FacturePrestation::where('facture_id', $factureId)
                ->whereIn('prestation_id', $prestationIds)
                ->pluck('prestation_id')
                ->toArray();

            $invalidPrestationIds = $prestationIds->diff($validPrestationIds);
            if ($invalidPrestationIds->isNotEmpty()) {
                throw new \Exception(
                    "Les prestations suivantes ne sont pas associées à la facture ID {$factureId}: " . $invalidPrestationIds->implode(', ')
                );
            }

            // Récupérer les prestations existantes
            $existingPrestationReductions = ReductionPrestation::where('reduction_id', $existingReduction->id)
                ->pluck('prestation_id')
                ->toArray();

            foreach ($prestations as $prestation) {
                // Mettre à jour ou créer la prestation
                ReductionPrestation::updateOrCreate(
                    [
                        'reduction_id' => $existingReduction->id,
                        'prestation_id' => $prestation['id']
                    ],
                    [
                        'montant_reduction' => $prestation['montant_reduction'],
                        'updated_by' => auth()->id(),
                        'created_by' => auth()->id()
                    ]
                );
            }

            // Supprimer les prestations qui ne sont plus dans la liste
            $prestationsToKeep = collect($prestations)->pluck('id')->toArray();
            ReductionPrestation::where('reduction_id', $existingReduction->id)
                ->whereNotIn('prestation_id', $prestationsToKeep)
                ->delete();

            Log::channel('asnec-health')->info('Prestations liées à la réduction mises à jour', [
                'reduction_id' => $existingReduction->id,
                'updated_prestations' => $prestationsToKeep
            ]);

            DB::commit();
            return [$existingReduction];
        } catch (\Exception $e) {
            DB::rollBack();
            throw $e;
        }
    }

    public function rejectReduction(int $id, string $motifRefus): array
    {
        DB::beginTransaction();
        try {
            $reduction = Reduction::with('reduction_prestations')->findOrFail($id);

            // Vérifier si toutes les réductions de prestations sont déjà refusées
            if ($reduction->reduction_prestations->every(fn($rp) => $rp->status === 'refusée')) {
                Log::channel('asnec-health')->error('La réduction a déjà été refusée', [
                    'reduction_id' => $id,
                    'refused_by' => auth()->id(),
                    'motif' => $motifRefus
                ]);
                throw new \Exception('Cette réduction a déjà été refusée.');
            }

            $totalReductionAnnulee = 0;
            foreach ($reduction->reduction_prestations as $reductionPrestation) {
                // Si la réduction était déjà approuvée, on doit annuler son effet
                if ($reductionPrestation->status === 'approuvée') {
                    // Récupérer et mettre à jour la prestation dans FacturePrestation
                    $facturePrestation = FacturePrestation::where('facture_id', $reduction->facture_id)
                        ->where('prestation_id', $reductionPrestation->prestation_id)
                        ->first();

                    if ($facturePrestation) {
                        // Restaurer le montant original de la prestation
                        $facturePrestation->montant_prestation += $reductionPrestation->montant_reduction;
                        $facturePrestation->save();

                        $totalReductionAnnulee += $reductionPrestation->montant_reduction;

                        Log::channel('asnec-health')->info('Annulation de la réduction sur la prestation', [
                            'prestation_id' => $facturePrestation->id,
                            'ancien_montant' => $facturePrestation->montant_prestation - $reductionPrestation->montant_reduction,
                            'nouveau_montant' => $facturePrestation->montant_prestation,
                            'montant_reduction_annule' => $reductionPrestation->montant_reduction
                        ]);
                    }
                }

                // Mettre à jour le statut de la réduction de prestation
                $reductionPrestation->status = 'refusée';
                $reductionPrestation->date_refus = now();
                $reductionPrestation->refused_by = auth()->id();
                $reductionPrestation->motif_refus = $motifRefus;
                $reductionPrestation->updated_by = auth()->id();
                $reductionPrestation->save();
            }

            // Si des réductions avaient été approuvées, mettre à jour le montant total de la facture
            if ($totalReductionAnnulee > 0) {
                $facture = Facture::findOrFail($reduction->facture_id);
                $facture->montant_reduction -= $totalReductionAnnulee;
                $facture->montant_a_payer = $facture->montant_total - $facture->montant_reduction;
                $facture->save();

                Log::channel('asnec-health')->info('Mise à jour du montant de la facture après refus', [
                    'facture_id' => $facture->id,
                    'montant_reduction_annule' => $totalReductionAnnulee,
                    'nouveau_montant_reduction' => $facture->montant_reduction,
                    'nouveau_montant_a_payer' => $facture->montant_a_payer
                ]);
            }

            DB::commit();
            return [$reduction];
        } catch (\Exception $e) {
            DB::rollBack();
            throw $e;
        }
    }

    public function approvalReduction(int $id, ?string $motifAcceptation = null): array
    {
        DB::beginTransaction();
        try {
            $reduction = Reduction::with('reduction_prestations')->findOrFail($id);

            // Vérifier si toutes les réductions de prestations sont déjà approuvées
            if ($reduction->reduction_prestations->every(fn($rp) => $rp->status === 'approuvée')) {
                Log::channel('asnec-health')->error('La réduction a déjà été entièrement traitée', [
                    'reduction_id' => $id,
                    'approved_by' => auth()->id(),
                    'motif' => $motifAcceptation
                ]);
                throw new \Exception('Cette réduction a déjà été traitée.');
            }

            $totalReduction = 0;
            foreach ($reduction->reduction_prestations as $reductionPrestation) {
                if ($reductionPrestation->status !== 'approuvée') {
                    // Mettre à jour le statut de chaque réduction de prestation
                    $reductionPrestation->status = 'approuvée';
                    $reductionPrestation->date_approuve = now();
                    $reductionPrestation->approuved_by = auth()->id();
                    $reductionPrestation->motif_acceptation = $motifAcceptation;
                    $reductionPrestation->updated_by = auth()->id();
                    $reductionPrestation->save();

                    // Mettre à jour le montant de la prestation dans FacturePrestation
                    $facturePrestation = FacturePrestation::where('facture_id', $reduction->facture_id)
                        ->where('prestation_id', $reductionPrestation->prestation_id)
                        ->first();

                    if ($facturePrestation) {
                        $facturePrestation->montant_prestation -= $reductionPrestation->montant_reduction;
                        $facturePrestation->save();

                        $totalReduction += $reductionPrestation->montant_reduction;

                        Log::channel('asnec-health')->info('Mise à jour du montant de la prestation', [
                            'prestation_id' => $facturePrestation->id,
                            'ancien_montant' => $facturePrestation->montant_prestation + $reductionPrestation->montant_reduction,
                            'nouveau_montant' => $facturePrestation->montant_prestation,
                            'montant_reduction' => $reductionPrestation->montant_reduction
                        ]);
                    }
                }
            }

            // Mettre à jour le montant total de la facture
            $facture = Facture::findOrFail($reduction->facture_id);
            $facture->montant_reduction += $totalReduction;
            $facture->montant_a_payer = $facture->montant_total - $facture->montant_reduction;
            $facture->save();

            DB::commit();
            return [$reduction];
        } catch (\Exception $e) {
            DB::rollBack();
            throw $e;
        }
    }

    /**
     * @param int $id
     * @return bool
     */
    public function deleteReduction(int $id): bool
    {
        return true;
    }
}
