<?php

namespace Asnec\Depenses\App\Services;

use Asnec\Depenses\App\Interfaces\PaiementInterface;
use Asnec\Depenses\App\Models\BonCaisse;
use Asnec\Depenses\App\Models\DocumentEngagement;
use Asnec\Depenses\App\Models\ExpressionBesoin;
use Asnec\Depenses\App\Models\Mandat;
use Asnec\Depenses\App\Models\ProgrammationMandat;
use Asnec\Raa\App\Models\Paiement;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

class PaiementService implements PaiementInterface
{
    public function getAllPaiements(): Collection
    {
        return Paiement::with(['bonCaisse'])
            ->orderBy('created_at', 'desc')
            ->get();
    }

    public function getPaiementById(int $id): mixed
    {
        return Paiement::with(['bonCaisse'])
            ->findOrFail($id);
    }

    public function createPaiement(array $data): mixed
    {
        try {
            // 1. Créer le document d'engagement
            $documentEngagement = DocumentEngagement::create([
                'nature' => 'demande',
                'created_by' => auth()->id(),
                'type_procedure' => 'normale',
                // Ajoute d'autres champs si besoin
            ]);

            // 2. Gestion des fichiers joints (comme MandatService)
            if (isset($data['files']) && is_array($data['files'])) {
                foreach ($data['files'] as $index => $file) {
                    if ($file instanceof \Illuminate\Http\UploadedFile && $file->isValid()) {
                        $fileName = time() . '_' . $file->getClientOriginalName();
                        $filePath = $file->storeAs('paiements', $fileName, 'public');

                        $fileModel = \App\Models\File::create([
                            'name' => $fileName,
                            'path' => $filePath
                        ]);

                        $documentEngagement->files()->create([
                            'file_id' => $fileModel->id,
                            'is_principal' => $index === 0
                        ]);
                    }
                }
            }

            // 3. Créer le paiement avec le document_engagement_id
            $data['document_engagement_id'] = $documentEngagement->id;
            unset($data['files']); // On ne stocke pas les fichiers dans la table paiement
            if (empty($data['ref'])) {
                $data['ref'] = 'PAI-' . Str::random(8);
            }
            $paiement = Paiement::create($data);

            // 4. Trouver le mandat lié au bon de caisse et mettre à jour info_paiement
            $bonCaisse = BonCaisse::findOrFail($data['bon_caisse_id']);
            $mandat = Mandat::findOrFail($bonCaisse->mandat_id);
            $mandat->update(['etat_paiement' => "paye"]);
            $paiement->update(['montant_a_payer' => $mandat->montant]);

            // 4b. Mettre à jour info_paiement de l'expression de besoin liée au document_engagement du mandat
            $expressionBesoin = ExpressionBesoin::where('document_engagement_id', $mandat->document_engagement_id)->first();
            if ($expressionBesoin) {
                $expressionBesoin->update(['info_paiement' => 1]);
            }

            // 5. Mettre à jour le statut de paiement de la programmation du mandat
            ProgrammationMandat::where('mandat_id', $mandat->id)
                ->update(['status_traitement' => 'paye']);

            return $paiement->load(['bonCaisse']);
        } catch (\Exception $e) {
            Log::channel('asnec-health')->error($e->getMessage() . " " . $e->getTraceAsString() . " " . $e->getFile() . " " . $e->getLine());
            throw $e;
        }
    }

    public function updatePaiement(array $data, int $id): mixed
    {
        try {
            $paiement = Paiement::findOrFail($id);
            $paiement->update($data);

            // Mettre à jour le mandat lié
            $bonCaisse = BonCaisse::findOrFail($paiement->bon_caisse_id);
            $mandat = Mandat::findOrFail($bonCaisse->mandat_id);
            $mandat->update(['etat_paiement' => "paye"]);

            // Mettre à jour l'expression de besoin liée
            $expressionBesoin = ExpressionBesoin::where('document_engagement_id', $mandat->document_engagement_id)->first();
            if ($expressionBesoin) {
                $expressionBesoin->update(['info_paiement' => 1]);
            }

            // Mettre à jour la programmation du mandat
            ProgrammationMandat::where('mandat_id', $mandat->id)
                ->update(['statut_paiement' => 'paye']);

            // (Optionnel) Gérer les fichiers joints si tu veux permettre l'update des fichiers

            return $paiement->load(['bonCaisse']);
        } catch (\Exception $e) {
            Log::channel('asnec-health')->error($e->getMessage() . " " . $e->getTraceAsString() . " " . $e->getFile() . " " . $e->getLine());
            throw $e;
        }
    }

    public function deletePaiement(int $id): bool
    {
        try {
            $paiement = Paiement::findOrFail($id);
            return $paiement->delete();
        } catch (\Exception $e) {
            Log::channel('asnec-health')->error($e->getMessage() . " " . $e->getTraceAsString() . " " . $e->getFile() . " " . $e->getLine());
            throw $e;
        }
    }
}
