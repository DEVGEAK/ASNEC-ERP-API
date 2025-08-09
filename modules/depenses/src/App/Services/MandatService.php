<?php

namespace Asnec\Depenses\App\Services;

use App\Traits\AuthUserTrait;
use Asnec\Depenses\App\Interfaces\MandatInterface;
use Asnec\Depenses\App\Models\DocumentEngagement;
use Asnec\Depenses\App\Models\Liquidation;
use Asnec\Depenses\App\Models\Mandat;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

class MandatService implements MandatInterface
{
    use AuthUserTrait;
    protected $relations2 = [
        'documentEngagement' => [
            'expressionBesoin' => [
                'ligneBesoins',
                'departmentDemandeur',
                'user',
                'typeBesoin'
            ],
            'ligne_budgetaire' => [
                'ligne_budget_elements' => [
                    'initialisation_budget',
                    'ligne_budgetaire' => [
                        'paragraphe' => [
                            'article' => [
                                'chapitre' => [
                                    'titre'
                                ]
                            ]
                        ]
                    ]
                ]
            ],
            'fournisseur',
            'files.file',
            'Historique_documents' => [
                'user',
                'departmentSender'
            ],
            'workflow_documents' => [
                'userSend',
                'userReceive',
                'departmentReceive',
                'departmentSend'
            ],
            'children' => [
                'expressionBesoin.ligneBesoins',
                'fournisseur'
            ]
        ],
        'ligneBudgetaire' => [
            'ligne_budget_elements' => [
                'initialisation_budget',
                'ligne_budgetaire' => [
                    'paragraphe' => [
                        'article' => [
                            'chapitre' => [
                                'titre'
                            ]
                        ]
                    ]
                ]
            ]
        ],
        'parent',
        'children',
        'createdBy',
        'updatedBy'
    ];

    protected $relations = [
        'documentEngagement'=>[
            'children'=>[
                'expressionBesoin',
                'fournisseur'
            ],
        ],
        'createdBy'
    ];

    public function getAllMandats(): Collection
    {
        return Mandat::with($this->relations)
            ->orderBy('created_at', 'desc')
            ->get();
    }

    public function getAllMandatsByDepartmentId(): Collection
    {
        return Mandat::with($this->relations)
            ->whereHas('documentEngagement.workflow_documents', function ($query) {
                $query->where('department_receive_id', $this->getDepartmentId());
            })
            ->orderBy('created_at', 'desc')
            ->get();
    }

    public function getAllMandatsReceive(): Collection
    {
        $departmentId = $this->getDepartmentId();
        $userId = $this->getAuthenticatedUserId();

        $query = Mandat::with($this->relations2)
            ->whereHas('documentEngagement.workflow_documents', function($query) use ($departmentId, $userId) {
                $query->where('status', 'envoye')
                    ->where('department_receive_id', $departmentId)
                    ->where(function($q) use ($userId) {
                        $q->where('user_receive_id', $userId)
                            ->orWhereNull('user_receive_id');
                    });
            })
            ->orderBy('created_at', 'desc');

        return $query->get();
    }

    public function getMandatById(int $id): mixed
    {
        return Mandat::with($this->relations2)
            ->findOrFail($id);
    }

    public function createMandat(array $data): mixed
    {
        try {
            // Récupérer le document d'engagement existant
            $documentEngagement = DocumentEngagement::findOrFail($data['document_engagement_id']);
            $Liquidation = Liquidation::where('document_engagement_id', $documentEngagement->id)->first();
            if($Liquidation){
                $Liquidation->status_liquidation = 'effectue';
                $Liquidation->save();
            }
            
            $documentenfant = DocumentEngagement::where('parent_id', $documentEngagement->id)->first();

            // Créer le mandat
            $mandat = Mandat::create([
                'ref' => $data['ref'] ?? 'MAND-' . Str::random(8),
                'date_mandat' => $data['date_mandat'],
                'montant' => $data['montant'],
                'status' => "brouillon",
                'observations' => $data['observations'],
                'document_engagement_id' => $documentEngagement->id,
                'ligne_budgetaire_id' => $documentenfant->ligne_budgetaire_id,
                'parent_id' => $data['parent_id'] ?? null,
                'created_by' => $this->getAuthenticatedUserId()
            ]);

            // Gestion des fichiers
            if (isset($data['files']) && is_array($data['files'])) {
                Log::info('Traitement des fichiers dans le service de mandat', ['count' => count($data['files'])]);

                foreach ($data['files'] as $index => $file) {
                    if ($file instanceof \Illuminate\Http\UploadedFile && $file->isValid()) {
                        $fileName = time() . '_' . $file->getClientOriginalName();
                        $filePath = $file->storeAs('mandats', $fileName, 'public');

                        Log::info('Fichier de mandat enregistré', [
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
                            'is_principal' => $index === 0
                        ]);
                    }
                }
            }

            return $mandat->load($this->relations);
        } catch (\Exception $e) {
            Log::channel('asnec-health')->error($e->getMessage() . " " . $e->getTraceAsString() . " " . $e->getFile() . " " . $e->getLine());
            throw $e;
        }
    }

    public function updateMandat(array $data, int $id): mixed
    {
        try {
            $mandat = Mandat::findOrFail($id);
            $documentEngagement = $mandat->documentEngagement;

            // Mise à jour des données de base
            $mandat->update([
                'date_mandat' => $data['date_mandat'] ?? $mandat->date_mandat,
                'montant' => $data['montant'] ?? $mandat->montant,
                'status' => $data['status'] ?? $mandat->status,
                'observations' => $data['observations'] ?? $mandat->observations,
                'ligne_budgetaire_id' => $data['ligne_budgetaire_id'] ?? $mandat->ligne_budgetaire_id,
                'parent_id' => $data['parent_id'] ?? $mandat->parent_id,
                'updated_by' => $this->getAuthenticatedUserId()
            ]);

            // Gestion des fichiers
            if (isset($data['files']) && is_array($data['files'])) {
                Log::info('Traitement des fichiers dans la mise à jour de mandat', ['count' => count($data['files'])]);

                // Supprimer les anciens fichiers si demandé
                if (isset($data['delete_old_files']) && $data['delete_old_files']) {
                    foreach ($documentEngagement->files as $oldFile) {
                        Storage::disk('public')->delete($oldFile->file->path);
                        $oldFile->delete();
                        $oldFile->file->delete();
                    }
                }

                foreach ($data['files'] as $index => $file) {
                    if ($file instanceof \Illuminate\Http\UploadedFile && $file->isValid()) {
                        $fileName = time() . '_' . $file->getClientOriginalName();
                        $filePath = $file->storeAs('mandats', $fileName, 'public');

                        Log::info('Fichier de mandat mis à jour', [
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
                    }
                }
            }

            return $mandat->load($this->relations);
        } catch (\Exception $e) {
            Log::channel('asnec-health')->error($e->getMessage() . " " . $e->getTraceAsString() . " " . $e->getFile() . " " . $e->getLine());
            throw $e;
        }
    }

    public function deleteMandat(int $id): bool
    {
        try {
            $mandat = Mandat::findOrFail($id);

            // Vérifier si le mandat a des enfants
            if ($mandat->children()->exists()) {
                throw new \Exception("Impossible de supprimer ce mandat car il a des mandats enfants");
            }

            return $mandat->delete();
        } catch (\Exception $e) {
            Log::channel('asnec-health')->error($e->getMessage() . " " . $e->getTraceAsString() . " " . $e->getFile() . " " . $e->getLine());
            throw $e;
        }
    }

    public function validerMandat(int $id): mixed
    {
        try {
            $mandat = Mandat::findOrFail($id);

            // Vérifier si le document d'engagement associé est validé
            if (!$mandat->documentEngagement || $mandat->documentEngagement->status !== 'valide') {
                throw new \Exception("Le document d'engagement associé doit être validé avant de valider le mandat");
            }

            // Vérifier si le mandat parent est validé (s'il existe)
            if ($mandat->parent && $mandat->parent->status !== 'valide') {
                throw new \Exception("Le mandat parent doit être validé avant de valider ce mandat");
            }

            $mandat->update([
                'status' => 'valide',
                'updated_by' => $this->getAuthenticatedUserId()
            ]);

            return $mandat->load($this->relations);
        } catch (\Exception $e) {
            Log::channel('asnec-health')->error("Erreur lors de la validation du mandat: " . $e->getMessage());
            throw $e;
        }
    }

    public function rejeterMandat(int $id): mixed
    {
        try {
            $mandat = Mandat::findOrFail($id);

            // Vérifier si le mandat a des enfants validés
            if ($mandat->children()->where('status', 'valide')->exists()) {
                throw new \Exception("Impossible de rejeter ce mandat car il a des mandats enfants validés");
            }

            $mandat->update([
                'status' => 'rejete',
                'updated_by' => $this->getAuthenticatedUserId()
            ]);

            return $mandat->load($this->relations);
        } catch (\Exception $e) {
            Log::channel('asnec-health')->error("Erreur lors du rejet du mandat: " . $e->getMessage());
            throw $e;
        }
    }

    public function traitementMandatDepense(int $id, string $action, ?string $observations = null): mixed
    {
        try {
            $mandat = Mandat::findOrFail($id);

            // Vérifier si le mandat est dans un état valide pour le traitement
            if ($mandat->status !== 'valide') {
                throw new \Exception("Le mandat doit être validé avant de pouvoir être traité");
            }

            // Définir les nouveaux états selon l'action
            $etatPaiement = $action === 'rejeter' ? 'rejete' : 'instance_paiement';
            $etatTraitement = $action === 'rejeter' ? 'termine' : 'agent_comptable';

            // Préparer le motif pour l'historique
            $typeAction = $action === 'rejeter' ? 'Rejet du mandat' : 'Mise en instance de paiement du mandat';
            $motif = $observations ? $typeAction . ' : ' . $observations : $typeAction;

            // Mise à jour du mandat
            $mandat->update([
                'etat_paiement' => $etatPaiement,
                'etat_traitement' => $etatTraitement,
                'observations' => $observations ?? $mandat->observations,
                'updated_by' => $this->getAuthenticatedUserId()
            ]);

            // Créer l'entrée dans l'historique avec les observations dans le champ motif
            $mandat->documentEngagement->Historique_documents()->create([
                'motif' => $motif,
                'user_id' => $this->getAuthenticatedUserId(),
                'department_sender_id' => $this->getDepartmentId()
            ]);

            return $mandat->load($this->relations2);
        } catch (\Exception $e) {
            Log::channel('asnec-health')->error("Erreur lors du traitement du mandat de dépense: " . $e->getMessage());
            throw $e;
        }
    }
}
