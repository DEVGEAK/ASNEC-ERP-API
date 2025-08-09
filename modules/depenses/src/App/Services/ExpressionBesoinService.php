<?php

namespace Asnec\Depenses\App\Services;

use App\Traits\AuthUserTrait;
use Asnec\Depenses\App\Interfaces\ExpressionBesoinInterface;
use Asnec\Depenses\App\Models\DocumentEngagement;
use Asnec\Depenses\App\Models\ExpressionBesoin;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;

class ExpressionBesoinService implements ExpressionBesoinInterface
{
    use AuthUserTrait;

    public $relations = ['ligneBesoins', 'departmentDemandeur',
        'user', 'typeBesoin','documentEngagement'];

        public $relations2 = [
            'ligneBesoins',
            'departmentDemandeur',
            'user',
            'typeBesoin',
            'documentEngagement' => [
                'parent.expressionBesoin.departmentDemandeur',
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
                ]
            ]
        ];

        /**
         * Récupère toutes les expressions de besoins en attente d'archivage par département
         */
        public function getAllExpressionBesoins(string $nature): mixed
        {
            $expression = ExpressionBesoin::with([
                'ligneBesoins', 'departmentDemandeur',
                'user', 'typeBesoin', 'documentEngagement'=>[
                    'workflow_documents',
                    'fournisseur',
                    'parent.expressionBesoin',
                ]
            ])
                ->orderBy("created_at", "desc")
                ->where("department_demandeur_id", $this->getDepartmentId())
                ->where("status_archivage", "en_attente")
                /*->where(function($query) {
                    $query->where("etat_traitement", "rejetée")
                          ->orWhere("etat_traitement", "en_attente");
                })*/
                ->whereHas('documentEngagement', function($query) use ($nature) {
                    $query->where('nature', $nature);
                });

            return $expression->get();
        }

        public function getAllBonCommandeReceive(): Collection
        {
            $departmentId = $this->getDepartmentId();
            $userId = $this->getAuthenticatedUserId();

            $query = ExpressionBesoin::with($this->relations2)
                ->join('document_engagements', 'expression_besoins.document_engagement_id', '=', 'document_engagements.id')
                ->where('document_engagements.nature', 'bon-commande')
                ->where('expression_besoins.status', 'validé')  // Spécifier la table
                ->whereHas('documentEngagement.workflow_documents', function($query) use ($departmentId, $userId) {
                    $query->where('status', 'envoye')
                        ->where('status_traitement', 'en cours')
                        ->where('department_receive_id', $departmentId)
                        ->where(function($q) use ($userId) {
                            $q->where('user_receive_id', $userId)
                                ->orWhereNull('user_receive_id');
                        });
                })
                ->select('expression_besoins.*')
                ->orderBy('expression_besoins.created_at', 'desc');

            return $query->get();
        }

    public function getAllExpressionById($id)
    {
        $expression = ExpressionBesoin::with($this->relations2);
            return $expression->findOrFail($id);
    }


    public function createExpressionBesoin(array $data, string $nature): mixed
    {
        try {
            $documentEngagement = new DocumentEngagement();
            $documentEngagement->nature = $nature;
            $documentEngagement->parent_id = $data['parent_id'] ?? null;
            $documentEngagement->created_by = $this->getAuthenticatedUserId();
            $documentEngagement->element_document_id = $data['element_document_id'] ?? null;
            $documentEngagement->ligne_budgetaire_id = $data['ligne_budgetaire_id'] ?? null;
            $documentEngagement->fournisseur_id = $data['fournisseur_id'] ?? null;
            $documentEngagement->type_procedure = $data['type_procedure'] ?? 'normale';
            $documentEngagement->save();

            $expression = ExpressionBesoin::where('document_engagement_id', $documentEngagement->id)->first();  
            if($expression){
                $expression->step_bon_commande_initie_logistique = 1;
                $expression->save();
            }

            if($nature == "bon-commande"){
                $expression = ExpressionBesoin::create([
                    'ref_commande' => 'EB-' . Str::random(8),
                    'ref' => 'BC-' . Str::random(8),
                    'objet' => $data['objet'] ?? null,
                    'justification' => $data['justification'] ?? null,
                    'department_demandeur_id' => $this->getDepartmentId(),
                    'type_besoin_id' => $data['type_besoin_id'],
                    'user_id' => $this->getAuthenticatedUserId(),
                    'status' => 'brouillon',
                    'document_engagement_id' => $documentEngagement->id,
                ]);
            } else {
                $expression = ExpressionBesoin::create([
                    'ref' => 'EB-' . Str::random(8),
                    'ref_commande' => null,
                    'objet' => $data['objet'] ?? null,
                    'justification' => $data['justification'] ?? null,
                    'department_demandeur_id' => $this->getDepartmentId(),
                    'type_besoin_id' => $data['type_besoin_id'],
                    'user_id' => $this->getAuthenticatedUserId(),
                    'status' => 'brouillon',
                    'document_engagement_id' => $documentEngagement->id,
                ]);
            }

            // Création des lignes de besoins
            if (isset($data['lignes']) && is_array($data['lignes'])) {
                foreach ($data['lignes'] as $ligne) {
                    $expression->ligneBesoins()->create([
                        'designation' => $ligne['designation'],
                        'quantite' => $ligne['quantite'],
                        'prix_unitaire' => $ligne['prix_unitaire'] ?? null
                    ]);
                }
            }

            // Gestion des fichiers
            if (isset($data['files']) && is_array($data['files'])) {
                Log::info('Traitement des fichiers dans le service', ['count' => count($data['files'])]);

                foreach ($data['files'] as $index => $file) {
                    // Vérifier que le fichier est bien une instance de UploadedFile
                    if ($file instanceof \Illuminate\Http\UploadedFile && $file->isValid()) {
                        $fileName = time() . '_' . $file->getClientOriginalName();
                        $filePath = $file->storeAs('expressions_besoins', $fileName, 'public');

                        Log::info('Fichier enregistré', [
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
                        Log::warning('Fichier invalide ou non présent', [
                            'index' => $index,
                            'isUploadedFile' => $file instanceof \Illuminate\Http\UploadedFile,
                            'isValid' => $file instanceof \Illuminate\Http\UploadedFile ? $file->isValid() : false
                        ]);
                    }
                }
            } else {
                Log::info('Aucun fichier à traiter dans le service');
            }

            return $expression->load($this->relations);
        } catch (\Exception $e) {
            Log::channel('asnec-health')->error($e->getMessage() . " " . $e->getTraceAsString() . " " . $e->getFile() . " " . $e->getLine());
            throw $e;
        }
    }

    public function updateExpressionBesoin(array $data, int $id): mixed
    {
        try {
            $expression = ExpressionBesoin::findOrFail($id);
            $documentEngagement = $expression->documentEngagement;

            $expression->update([
                'objet' => $data['objet'],
                'justification' => $data['justification'],
                'type_besoin_id' => $data['type_besoin_id'],
            ]);

            // Supprimer les anciennes lignes
            $expression->ligneBesoins()->delete();

            // Créer les nouvelles lignes
            foreach ($data['lignes'] as $ligne) {
                $expression->ligneBesoins()->create([
                    'designation' => $ligne['designation'],
                    'quantite' => $ligne['quantite'],
                    'prix_unitaire' => $ligne['prix_unitaire'] ?? null
                ]);
            }

            // Gestion des fichiers
            if (isset($data['files']) && is_array($data['files'])) {
                Log::info('Traitement des fichiers dans la mise à jour', ['count' => count($data['files'])]);

                // Supprimer les anciens fichiers si demandé
                if (isset($data['delete_old_files']) && $data['delete_old_files']) {
                    foreach ($documentEngagement->files as $oldFile) {
                        // Supprimer le fichier physique
                        //\Storage::disk('public')->delete($oldFile->file->path);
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
                        $filePath = $file->storeAs('expressions_besoins', $fileName, 'public');

                        Log::info('Fichier mis à jour', [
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
                        Log::warning('Fichier invalide ou non présent', [
                            'index' => $index,
                            'isUploadedFile' => $file instanceof \Illuminate\Http\UploadedFile,
                            'isValid' => $file instanceof \Illuminate\Http\UploadedFile ? $file->isValid() : false
                        ]);
                    }
                }
            } else {
                Log::info('Aucun fichier à traiter dans la mise à jour');
            }

            return $expression->load($this->relations);
        } catch (\Exception $e) {
            Log::channel('asnec-health')->error($e->getMessage() . " " . $e->getTraceAsString() . " " . $e->getFile() . " " . $e->getLine());
            throw $e;
        }
    }

    public function deleteExpressionBesoin(int $id): bool
    {
        try {
            $expression = ExpressionBesoin::findOrFail($id);
            return $expression->delete();
        } catch (\Exception $e) {
            Log::channel('asnec-health')->error($e->getMessage() . " " . $e->getTraceAsString() . " " . $e->getFile() . " " . $e->getLine());
            throw $e;
        }
    }

    public function validerExpressionBesoin(int $id): mixed
    {
        try {
            $expression = ExpressionBesoin::findOrFail($id);
            $expression->update(['status' => 'validé']);
            return $expression->load($this->relations);
        } catch (\Exception $e) {
            throw $e;
        }
    }

    /**
     * Récupère toutes les expressions de besoins en cours de traitement par département
     */
    public function getExpressionsByWorkflowStatus()
    {
        $departmentId = $this->getDepartmentId();
        $userId = $this->getAuthenticatedUserId();

        return ExpressionBesoin::with(['departmentDemandeur', 'typeBesoin', 'documentEngagement.workflow_documents'])
            ->join('document_engagements', 'expression_besoins.document_engagement_id', '=', 'document_engagements.id')
            ->where('expression_besoins.status', 'validé')  // Ajout du filtre avec la table spécifiée
            //Ajoute le filtre document_engagements.nature = 'bon-commande'
            ->where('document_engagements.nature', 'demande')
            ->whereHas('documentEngagement.workflow_documents', function($query) use ($departmentId, $userId) {
                $query->where('status', 'envoye')
                    ->where('status_traitement', 'en cours')
                    ->where('department_receive_id', $departmentId)
                    ->where(function($q) use ($userId) {
                        $q->where('user_receive_id', $userId)
                            ->orWhereNull('user_receive_id');
                    });
            })
            ->select('expression_besoins.*')  // Important pour éviter les conflits
            ->orderBy("expression_besoins.created_at", "desc")
            ->get();
    }

    public function getExpressionsReject()
    {
        $departmentId = $this->getDepartmentId();

        return ExpressionBesoin::with(['departmentDemandeur','typeBesoin','documentEngagement.workflow_documents' => function($query) use ($departmentId) {
            $query->where('status', 'envoye')
                ->where('status_traitement', 'en cours')
                ->where('department_receive_id', $departmentId);
        }])
            ->whereHas('documentEngagement.workflow_documents', function($query) use ($departmentId) {
                $query->where('status', 'envoye')
                    ->where('status_traitement', 'en cours')
                    ->where('department_receive_id', $departmentId)
                    ->where('user_receive_id', $this->getAuthenticatedUserId());
            })
            ->get();
    }

    public function toggleArchiveExpressionBesoin(int $id): mixed
    {
        try {
            $expression = ExpressionBesoin::findOrFail($id);

            // Inverser le statut d'archivage
            $nouveauStatut = $expression->status_archivage === 'archivé' ? 'en_attente' : 'archivé';

            $expression->update([
                'status_archivage' => $nouveauStatut
            ]);

            $message = $nouveauStatut === 'archivé'
                ? 'Expression de besoin archivée avec succès'
                : 'Expression de besoin réouverte avec succès';

            return $expression;
        } catch (\Exception $e) {
            Log::channel('asnec-health')->error($e->getMessage() . " " . $e->getTraceAsString() . " " . $e->getFile() . " " . $e->getLine());
            throw $e;
        }
    }

    public function getArchivedExpressions(array $filters = []): Collection
    {
        try {
            // Log des filtres reçus
            Log::info('Filtres de recherche reçus:', $filters);

            $query = ExpressionBesoin::with($this->relations2)
                ->where('status_archivage', 'archivé');

            // Log de la requête initiale
            Log::info('Requête initiale:', [
                'sql' => $query->toSql(),
                'bindings' => $query->getBindings()
            ]);

            // Filtre par type de besoin
            if (!empty($filters['type_besoin_id'])) {
                $query->where('type_besoin_id', $filters['type_besoin_id']);
            }

            // Filtre par référence (recherche insensible à la casse)
            if (!empty($filters['ref'])) {
                $query->where(function($q) use ($filters) {
                    $q->where('ref', 'like', '%' . $filters['ref'] . '%')
                      ->orWhere('ref', 'like', '%' . strtoupper($filters['ref']) . '%')
                      ->orWhere('ref', 'like', '%' . strtolower($filters['ref']) . '%');
                });
            }

            // Filtre par date début
            if (!empty($filters['date_debut'])) {
                $query->whereDate('created_at', '>=', $filters['date_debut']);
            }

            // Filtre par date fin
            if (!empty($filters['date_fin'])) {
                $query->whereDate('created_at', '<=', $filters['date_fin']);
            }

            // Tri par date de création décroissante
            $query->orderBy('created_at', 'desc');

            // Log de la requête finale
            Log::info('Requête finale:', [
                'sql' => $query->toSql(),
                'bindings' => $query->getBindings()
            ]);

            $results = $query->get();

            // Log des résultats
            Log::info('Nombre de résultats trouvés:', ['count' => $results->count()]);

            return $results;
        } catch (\Exception $e) {
            Log::error('Erreur dans getArchivedExpressions:', [
                'message' => $e->getMessage(),
                'trace' => $e->getTraceAsString(),
                'file' => $e->getFile(),
                'line' => $e->getLine()
            ]);
            throw $e;
        }
    }

    public function associerLigneBudgetaire(array $data): mixed
    {
        try {
            $expression = ExpressionBesoin::findOrFail($data['bon_commande_id']);
            $documentEngagement = $expression->documentEngagement;

            // Vérifier que c'est bien un bon de commande
            if ($documentEngagement->nature !== 'bon-commande') {
                throw new \Exception("Cette opération n'est possible que pour les bons de commande");
            }

            // Mettre à jour la ligne budgétaire
            $documentEngagement->update([
                'ligne_budgetaire_id' => $data['ligne_budgetaire_id'],
                'updated_by' => $this->getAuthenticatedUserId()
            ]);

            // Retourner l'expression avec toutes les relations, y compris la ligne budgétaire et sa hiérarchie
            return $expression->load($this->relations2);
        } catch (\Exception $e) {
            Log::channel('asnec-health')->error($e->getMessage() . " " . $e->getTraceAsString() . " " . $e->getFile() . " " . $e->getLine());
            throw $e;
        }
    }
}
