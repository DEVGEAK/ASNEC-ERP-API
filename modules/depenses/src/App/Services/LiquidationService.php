<?php

namespace Asnec\Depenses\App\Services;

use App\Traits\AuthUserTrait;
use Asnec\Depenses\App\Interfaces\LiquidationInterface;
use Asnec\Depenses\App\Models\ExpressionBesoin;
use Asnec\Depenses\App\Models\Liquidation;
use Asnec\Depenses\App\Models\DocumentEngagement;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;
use Illuminate\Support\Facades\Storage;

class LiquidationService implements LiquidationInterface
{
    use AuthUserTrait;
    protected $relations2 = [
        'documentEngagement' => [
            'children'=>[
                'expressionBesoin.ligneBesoins',
                'fournisseur'
            ],
                'expressionBesoin' => [
                    'ligneBesoins',
                    'departmentDemandeur',
                    'user',
                    'typeBesoin',
                ],
                'files.file'
            ],
        'updatedBy',
        'bonEngagement'
    ];

    protected $relations = [
        'documentEngagement' => [
            'children'=>[
                'expressionBesoin',
                'fournisseur'
            ],
                'expressionBesoin' => [
                    'departmentDemandeur',
                    'user',
                    'typeBesoin',
                ],
            ],
    ];



    public function getAllLiquidations(): Collection
    {
        return Liquidation::with($this->relations)
            ->orderBy('created_at', 'desc')
            ->get();
    }

    public function getAllLiquidationsByDepartmentId(): Collection
    {
        return Liquidation::with($this->relations)
            ->whereHas('bonEngagement.documentEngagement.workflow_documents', function ($query) {
                $query->where('department_receive_id', $this->getDepartmentId());
            })
            ->orderBy('created_at', 'desc')
            ->get();
    }

    public function getLiquidationById(int $id): mixed
    {
        return Liquidation::with($this->relations2)
            ->findOrFail($id);
    }

    public function createLiquidation(array $data): mixed
    {
        try {
            // Récupérer le document d'engagement existant
            $documentEngagement = DocumentEngagement::findOrFail($data['document_engagement_id']);

            $expressionBesoin = $documentEngagement->expressionBesoin;
            $expressionBesoin->update([
                'info_livraison' => 1
            ]);

            // Créer la liquidation
            $liquidation = Liquidation::create([
                'ref' => $data['ref'] ?? 'LIQ-' . Str::random(8),
                'date_liquidation' => $data['date_liquidation'],
                'status' => 'valide',
                'status_liquidation' => 'en_attente',
                //'bon_engagement_id' => $data['bon_engagement_id'],
                'document_engagement_id' => $documentEngagement->id,
                'observations' => $data['observations'] ?? null,
                'created_by' => $this->getAuthenticatedUserId()
            ]);

            $expressionBesoin = ExpressionBesoin::where('document_engagement_id', $documentEngagement->id)->first();
            $expressionBesoin->etat_traitement = "livre";
            $expressionBesoin->save();

            // Gestion des fichiers
            if (isset($data['files']) && is_array($data['files'])) {
                Log::info('Traitement des fichiers dans le service de liquidation', ['count' => count($data['files'])]);

                foreach ($data['files'] as $index => $file) {
                    // Vérifier que le fichier est bien une instance de UploadedFile
                    if ($file instanceof \Illuminate\Http\UploadedFile && $file->isValid()) {
                        $fileName = time() . '_' . $file->getClientOriginalName();
                        $filePath = $file->storeAs('liquidations', $fileName, 'public');

                        Log::info('Fichier de liquidation enregistré', [
                            'originalName' => $file->getClientOriginalName(),
                            'storedName' => $fileName,
                            'path' => $filePath
                        ]);

                        // Créer l'enregistrement du fichier
                        $fileModel = \App\Models\File::create([
                            'name' => $fileName,
                            'path' => $filePath
                        ]);

                        // Lier le fichier au document d'engagement
                        $documentEngagement->files()->create([
                            'file_id' => $fileModel->id,
                            'is_principal' => $index === 0 // Le premier fichier est considéré comme principal
                        ]);
                    } else {
                        Log::warning('Fichier de liquidation invalide ou non présent', [
                            'index' => $index,
                            'isUploadedFile' => $file instanceof \Illuminate\Http\UploadedFile,
                            'isValid' => $file instanceof \Illuminate\Http\UploadedFile ? $file->isValid() : false
                        ]);
                    }
                }
            } else {
                Log::info('Aucun fichier à traiter dans le service de liquidation');
            }

            return $liquidation->load($this->relations);
        } catch (\Exception $e) {
            Log::channel('asnec-health')->error($e->getMessage() . " " . $e->getTraceAsString() . " " . $e->getFile() . " " . $e->getLine());
            throw $e;
        }
    }

    public function updateLiquidation(array $data, int $id): mixed
    {
        try {
            $liquidation = Liquidation::findOrFail($id);
            $documentEngagement = $liquidation->documentEngagement;

            // Mise à jour des données de base
            $liquidation->update([
                'date_liquidation' => $data['date_liquidation'] ?? $liquidation->date_liquidation,
                'status' => $data['status'] ?? $liquidation->status,
                'observations' => $data['observations'] ?? $liquidation->observations,
                'updated_by' => $this->getAuthenticatedUserId()
            ]);

            // Gestion des fichiers
            if (isset($data['files']) && is_array($data['files'])) {
                Log::info('Traitement des fichiers dans la mise à jour de liquidation', ['count' => count($data['files'])]);

                // Supprimer les anciens fichiers si demandé
                if (isset($data['delete_old_files']) && $data['delete_old_files']) {
                    foreach ($documentEngagement->files as $oldFile) {
                        // Supprimer le fichier physique
                        \Storage::disk('public')->delete($oldFile->file->path);
                        // Supprimer l'enregistrement de la relation
                        $oldFile->delete();
                        // Supprimer l'enregistrement du fichier
                        $oldFile->file->delete();
                    }
                }

                foreach ($data['files'] as $index => $file) {
                    // Vérifier que le fichier est bien une instance de UploadedFile
                    if ($file instanceof \Illuminate\Http\UploadedFile && $file->isValid()) {
                        $fileName = time() . '_' . $file->getClientOriginalName();
                        $filePath = $file->storeAs('liquidations', $fileName, 'public');

                        Log::info('Fichier de liquidation mis à jour', [
                            'originalName' => $file->getClientOriginalName(),
                            'storedName' => $fileName,
                            'path' => $filePath
                        ]);

                        // Créer l'enregistrement du fichier
                        $fileModel = \App\Models\File::create([
                            'name' => $fileName,
                            'path' => $filePath
                        ]);

                        // Lier le fichier au document d'engagement
                        $documentEngagement->files()->create([
                            'file_id' => $fileModel->id,
                            'is_principal' => $index === 0 && (!isset($data['delete_old_files']) || !$data['delete_old_files'])
                        ]);
                    } else {
                        Log::warning('Fichier de liquidation invalide ou non présent', [
                            'index' => $index,
                            'isUploadedFile' => $file instanceof \Illuminate\Http\UploadedFile,
                            'isValid' => $file instanceof \Illuminate\Http\UploadedFile ? $file->isValid() : false
                        ]);
                    }
                }
            } else {
                Log::info('Aucun fichier à traiter dans la mise à jour de liquidation');
            }

            return $liquidation->load($this->relations);
        } catch (\Exception $e) {
            Log::channel('asnec-health')->error($e->getMessage() . " " . $e->getTraceAsString() . " " . $e->getFile() . " " . $e->getLine());
            throw $e;
        }
    }

    public function deleteLiquidation(int $id): bool
    {
        try {
            $liquidation = Liquidation::findOrFail($id);
            return $liquidation->delete();
        } catch (\Exception $e) {
            Log::channel('asnec-health')->error($e->getMessage() . " " . $e->getTraceAsString() . " " . $e->getFile() . " " . $e->getLine());
            throw $e;
        }
    }

    public function validerLiquidation(int $id): mixed
    {
        try {
            $liquidation = Liquidation::findOrFail($id);

            // Vérifier si le bon d'engagement associé est validé
            if (!$liquidation->bonEngagement || $liquidation->bonEngagement->status !== 'valide') {
                throw new \Exception("Le bon d'engagement associé doit être validé avant de valider la liquidation");
            }

            // Mettre à jour le statut du bon d'engagement
            $liquidation->bonEngagement->update(['etat' => 'Payé']);

            return $liquidation->load($this->relations);
        } catch (\Exception $e) {
            Log::channel('asnec-health')->error("Erreur lors de la validation de la liquidation: " . $e->getMessage());
            throw $e;
        }
    }

    public function rejeterLiquidation(int $id): mixed
    {
        try {
            $liquidation = Liquidation::findOrFail($id);
            // Vous pouvez ajouter ici la logique spécifique pour le rejet
            return $liquidation->load($this->relations);
        } catch (\Exception $e) {
            throw $e;
        }
    }
}
