<?php

namespace Asnec\Crm\App\Services;

use App\Traits\AuthUserTrait;
use Asnec\Crm\App\Interfaces\IOpportuniteService;
use Asnec\Crm\Facades\CrmCode;
use Asnec\Crm\App\Models\Opportunite;
use Asnec\Crm\App\Models\Lead;
use Asnec\Crm\App\Models\HistoriqueOpportunite;
use Illuminate\Database\QueryException;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use Carbon\Carbon;

class OpportuniteService implements IOpportuniteService
{
    use AuthUserTrait;
    /**
     * Récupérer toutes les opportunités avec filtres
     */
    public function getAllOpportunites(array $filters = [])
    {
        $query = Opportunite::with([
            'lead',
            'tiers',
            'competitors',
            'competitorChoisi',
            'raisonPerte:id,name',
            'raisonGagne:id,name',
            'categorieOpportunite:id,code,name',
            // Ne pas charger createdBy/updatedBy car les colonnes nom, prenom n'existent pas dans users
            // Elles sont dans agents->personne
        ]);

        // Filtres
        if (isset($filters['etape_pipeline'])) {
            $query->where('etape_pipeline', $filters['etape_pipeline']);
        }

        if (isset($filters['priorite'])) {
            $query->where('priorite', $filters['priorite']);
        }

        if (isset($filters['categorie_opportunite_id'])) {
            $query->where('categorie_opportunite_id', $filters['categorie_opportunite_id']);
        }

        if (isset($filters['lead_id'])) {
            $query->where('lead_id', $filters['lead_id']);
        }

        if (isset($filters['tiers_id'])) {
            $query->where('tiers_id', $filters['tiers_id']);
        }

        if (isset($filters['montant_min'])) {
            $query->where('budget_estimatif', '>=', $filters['montant_min']);
        }

        if (isset($filters['montant_max'])) {
            $query->where('budget_estimatif', '<=', $filters['montant_max']);
        }

        if (isset($filters['date_cloture_debut'])) {
            $query->where('date_cloture_prevue', '>=', $filters['date_cloture_debut']);
        }

        if (isset($filters['date_cloture_fin'])) {
            $query->where('date_cloture_prevue', '<=', $filters['date_cloture_fin']);
        }

        // Recherche
        if (isset($filters['search'])) {
            $search = $filters['search'];
            $query->where(function ($q) use ($search) {
                $q->where('nom_opportunite', 'like', "%{$search}%")
                  ->orWhere('code_opportunite', 'like', "%{$search}%");
            });
        }

        return $query->orderBy('created_at', 'desc')->get();
    }

    /**
     * Récupérer les opportunités avec pagination et filtres avancés
     *
     * @param array $filters
     * @param int $perPage
     * @return \Illuminate\Contracts\Pagination\LengthAwarePaginator
     */
    public function getOpportunitesWithFilters(array $filters = [], int $perPage = 20)
    {
        // Optimiser les relations chargées pour améliorer les performances
        $query = Opportunite::with([
            'sourceLead:id,name',
            'secteurActivite:id,name',
            'categorieOpportunite:id,code,name',
            'competitorChoisi:id,nom_concurrent',
            'raisonPerte:id,name',
            'raisonGagne:id,name',
            'lead' => function ($query) {
                $query->with([
                    'secteurActivite:id,name',
                    'sourceLead:id,name'
                ]);
            },
            'tiers:id,code_tiers,raison_sociale,nom,prenom,type',
            'competitors:id,nom_concurrent',
            // Ne pas charger createdBy/updatedBy car les colonnes nom, prenom n'existent pas dans users
            // Elles sont dans agents->personne. Si besoin, charger via: 'createdBy:id,username,email,agent_id' puis 'createdBy.agent.personne:id,nom,prenom'
        ]);

        // Recherche globale
        // JOIN au lieu de orWhereHas pour éviter les sous-requêtes corrélées (catastrophiques à grande échelle)
        if (!empty($filters['search'])) {
            $search = $filters['search'];
            $query->leftJoin('tiers AS search_tiers', 'opportunites.tiers_id', '=', 'search_tiers.id')
                  ->leftJoin('leads AS search_leads', 'opportunites.lead_id', '=', 'search_leads.id')
                  ->where(function ($q) use ($search) {
                      $q->where('opportunites.nom_opportunite', 'LIKE', "%{$search}%")
                        ->orWhere('opportunites.code_opportunite', 'LIKE', "%{$search}%")
                        ->orWhere('search_tiers.raison_sociale', 'LIKE', "%{$search}%")
                        ->orWhere('search_tiers.nom', 'LIKE', "%{$search}%")
                        ->orWhere('search_tiers.prenom', 'LIKE', "%{$search}%")
                        ->orWhere('search_tiers.code_tiers', 'LIKE', "%{$search}%")
                        ->orWhere('search_leads.nom_complet', 'LIKE', "%{$search}%")
                        ->orWhere('search_leads.entreprise', 'LIKE', "%{$search}%");
                  })
                  ->select('opportunites.*'); // éviter les colonnes ambiguës via le JOIN
        }

        // Filtre par catégorie d'opportunité (permet plusieurs catégories)
        if (!empty($filters['categorie_opportunite_id'])) {
            if (is_array($filters['categorie_opportunite_id'])) {
                $query->whereIn('categorie_opportunite_id', $filters['categorie_opportunite_id']);
            } else {
                $query->where('categorie_opportunite_id', $filters['categorie_opportunite_id']);
            }
        }

        // Filtre par étape du pipeline (permet plusieurs étapes)
        if (!empty($filters['etape_pipeline'])) {
            if (is_array($filters['etape_pipeline'])) {
                $query->whereIn('etape_pipeline', $filters['etape_pipeline']);
            } else {
                $query->where('etape_pipeline', $filters['etape_pipeline']);
            }
        }

        // Filtre par priorité (permet plusieurs priorités)
        if (!empty($filters['priorite'])) {
            if (is_array($filters['priorite'])) {
                $query->whereIn('priorite', $filters['priorite']);
            } else {
                $query->where('priorite', $filters['priorite']);
            }
        }

        // Filtre par tiers
        if (!empty($filters['tiers_id'])) {
            $query->where('tiers_id', $filters['tiers_id']);
        }

        // Filtre par lead
        if (!empty($filters['lead_id'])) {
            $query->where('lead_id', $filters['lead_id']);
        }

        // Filtre par budget estimatif (min et max)
        if (isset($filters['montant_min'])) {
            $query->where('budget_estimatif', '>=', $filters['montant_min']);
        }
        if (isset($filters['montant_max'])) {
            $query->where('budget_estimatif', '<=', $filters['montant_max']);
        }

        // Filtre par probabilité (min et max)
        if (isset($filters['probabilite_min'])) {
            $query->where('probabilite', '>=', $filters['probabilite_min']);
        }
        if (isset($filters['probabilite_max'])) {
            $query->where('probabilite', '<=', $filters['probabilite_max']);
        }

        // Filtre par date de clôture prévue
        if (!empty($filters['date_start'])) {
            $query->whereDate('date_cloture_prevue', '>=', $filters['date_start']);
        }
        if (!empty($filters['date_end'])) {
            $query->whereDate('date_cloture_prevue', '<=', $filters['date_end']);
        }

        // Filtre par date de création
        if (!empty($filters['date_creation_start'])) {
            $query->whereDate('created_at', '>=', $filters['date_creation_start']);
        }
        if (!empty($filters['date_creation_end'])) {
            $query->whereDate('created_at', '<=', $filters['date_creation_end']);
        }

        // Filtres du lead - ces champs s'appliquent au lead, donc on filtre via la relation lead
        // On ne filtre que les opportunités qui ont un lead_id (pas celles créées directement avec tiers_id)
        
        // Filtre par source du lead (permet plusieurs sources)
        if (!empty($filters['source_leads_id'])) {
            $sourceIds = is_array($filters['source_leads_id']) ? $filters['source_leads_id'] : [$filters['source_leads_id']];
            $query->whereNotNull('lead_id')
                  ->whereHas('lead', function ($leadQuery) use ($sourceIds) {
                      $leadQuery->whereIn('source_leads_id', $sourceIds);
                  });
        }

        // Filtre par secteur d'activité (permet plusieurs secteurs)
        if (!empty($filters['secteur_activite_id'])) {
            $secteurIds = is_array($filters['secteur_activite_id']) ? $filters['secteur_activite_id'] : [$filters['secteur_activite_id']];
            $query->whereNotNull('lead_id')
                  ->whereHas('lead', function ($leadQuery) use ($secteurIds) {
                      $leadQuery->whereIn('secteur_activite_id', $secteurIds);
                  });
        }

        // Filtre par type (permet plusieurs types)
        if (!empty($filters['type'])) {
            $types = is_array($filters['type']) ? $filters['type'] : [$filters['type']];
            $query->whereNotNull('lead_id')
                  ->whereHas('lead', function ($leadQuery) use ($types) {
                      $leadQuery->whereIn('type', $types);
                  });
        }

        // Filtre par taille (permet plusieurs tailles)
        if (!empty($filters['taille'])) {
            $tailles = is_array($filters['taille']) ? $filters['taille'] : [$filters['taille']];
            $query->whereNotNull('lead_id')
                  ->whereHas('lead', function ($leadQuery) use ($tailles) {
                      $leadQuery->whereIn('taille', $tailles);
                  });
        }

        // Filtre par intérêt (permet plusieurs intérêts)
        if (!empty($filters['interet'])) {
            $interets = is_array($filters['interet']) ? $filters['interet'] : [$filters['interet']];
            $query->whereNotNull('lead_id')
                  ->whereHas('lead', function ($leadQuery) use ($interets) {
                      $leadQuery->whereIn('interet', $interets);
                  });
        }

        // Note : budget_confirme supprimé (obsolète)

        // Tri par défaut : priorité puis date de création
        $sortBy = $filters['sort_by'] ?? 'created_at';
        $sortOrder = $filters['sort_order'] ?? 'desc';

        // Gérer le tri multiple (ex: "priorite,created_at")
        if (strpos($sortBy, ',') !== false) {
            $sortFields = explode(',', $sortBy);
            foreach ($sortFields as $field) {
                $field = trim($field);
                if ($field === 'priorite') {
                    // Tri personnalisé pour la priorité : HAUTE > MOYENNE > FAIBLE
                    $query->orderByRaw("CASE
                        WHEN priorite = 'HAUTE' THEN 1
                        WHEN priorite = 'MOYENNE' THEN 2
                        WHEN priorite = 'FAIBLE' THEN 3
                        ELSE 4
                    END");
                } else {
                    $query->orderBy($field, $sortOrder);
                }
            }
        } elseif ($sortBy === 'priorite') {
            // Tri personnalisé pour la priorité : HAUTE > MOYENNE > FAIBLE
            $query->orderByRaw("CASE
                WHEN priorite = 'HAUTE' THEN 1
                WHEN priorite = 'MOYENNE' THEN 2
                WHEN priorite = 'FAIBLE' THEN 3
                ELSE 4
            END");
            $query->orderBy('created_at', 'desc');
        } else {
            $query->orderBy($sortBy, $sortOrder);
        }

        // Pagination
        return $query->paginate($perPage);
    }

    /**
     * Récupérer une opportunité par son ID
     */
    public function getOpportuniteById(int $id)
    {
        if ($id <= 0) {
            throw new \Exception("ID d'opportunité invalide: {$id}");
        }
        
        // Charger uniquement les relations essentielles avec sélection de colonnes pour améliorer les performances
        $opportunite = Opportunite::with([
            'sourceLead:id,name',
            'secteurActivite:id,name',
            'raisonPerte:id,name',
            'raisonGagne:id,name',
            'competitorChoisi:id,nom_concurrent',
            'competitors:id,nom_concurrent',
            'lead' => function ($query) {
                $query->with([
                    'secteurActivite:id,name',
                    'sourceLead:id,name'
                ]);
            },
            'tiers:id,code_tiers,raison_sociale,nom,prenom,type,email,telephone',
            // Ne pas charger createdBy/updatedBy car les colonnes nom, prenom n'existent pas dans users
            // Elles sont dans agents->personne. Si besoin, charger via: 'createdBy:id,username,email,agent_id' puis 'createdBy.agent.personne:id,nom,prenom'
        ])->findOrFail($id);

        // Charger les historiques de manière limitée (50 derniers) pour améliorer les performances
        $opportunite->load([
            'historique' => function ($query) {
                $query->with(['user' => function ($q) {
                    $q->with(['agent.personne:id,nom,prenom']);
                }])
                      ->orderBy('created_at', 'desc')
                      ->orderBy('id', 'desc') // Tri secondaire pour garantir l'ordre
                      ->limit(50);
            },
            'activites' => function ($query) {
                $query->orderBy('created_at', 'desc')
                      ->limit(20);
            },
            'contacts' => function ($query) {
                $query->orderBy('created_at', 'desc')
                      ->limit(20);
            }
        ]);

        // S'assurer que l'historique est trié par ordre décroissant (plus récent en premier)
        if ($opportunite->historique) {
            $opportunite->historique = $opportunite->historique->sortByDesc('created_at')->values();
        }

        return $opportunite;
    }

    /**
     * Créer une nouvelle opportunité
     */
    public function createOpportunite(array $data)
    {
        return DB::transaction(function () use ($data) {
            // Générer le code unique si non fourni
            $hasCustomCode = !empty($data['code_opportunite']);

            // Ajouter l'utilisateur qui crée
            $data['created_by'] = $this->getAuthenticatedUserId();
            $maxAttempts = $hasCustomCode ? 1 : 5;
            $lastException = null;

            // Créer l'opportunité
            // L'observer gérera automatiquement :
            // - La création de l'historique
            // - La synchronisation avec le lead
            for ($attempt = 0; $attempt < $maxAttempts; $attempt++) {
                $payload = $data;

                if (!$hasCustomCode) {
                    $payload['code_opportunite'] = CrmCode::opportunite();
                }

                try {
                    // Retry on duplicate code to avoid races on the unique index.
                    $opportunite = Opportunite::create($payload);
                    return $opportunite->load(['lead', 'tiers', 'competitors']);
                } catch (QueryException $e) {
                    if (!$hasCustomCode && $this->isDuplicateOpportuniteCodeException($e)) {
                        $lastException = $e;
                        continue;
                    }

                    throw $e;
                }
            }

            // Charger les relations sans createdBy/updatedBy pour éviter l'erreur SQL
            // (les colonnes nom, prenom n'existent pas dans users, elles sont dans agents->personne)
            throw $lastException ?? new \RuntimeException("Impossible de gÃ©nÃ©rer un code d'opportunitÃ© unique.");
        });
    }

    /**
     * Mettre à jour une opportunité
     */
    public function updateOpportunite(int $id, array $data)
    {
        return DB::transaction(function () use ($id, $data) {
            $opportunite = Opportunite::findOrFail($id);
            $oldValues = $opportunite->toArray();

            // Ajouter l'utilisateur qui modifie
            $data['updated_by'] = $this->getAuthenticatedUserId();

            $opportunite->update($data);

            // Logger les changements (exclure les relations et timestamps)
            $excludedKeys = ['created_at', 'updated_at', 'deleted_at', 'lead', 'tiers', 'competitors', 'agents', 'propositions_commerciales'];
            
            foreach ($data as $key => $value) {
                // Ignorer les champs exclus
                if (in_array($key, $excludedKeys)) {
                    continue;
                }
                
                if (isset($oldValues[$key]) && $oldValues[$key] != $value) {
                    // Convertir les valeurs en string pour éviter l'erreur "Array to string conversion"
                    $oldValue = $oldValues[$key];
                    $oldValueStr = null;
                    if ($oldValue !== null && $oldValue !== '') {
                        if (is_array($oldValue)) {
                            $oldValueStr = json_encode($oldValue);
                        } elseif (is_object($oldValue)) {
                            $oldValueStr = json_encode($oldValue);
                        } elseif (is_bool($oldValue)) {
                            $oldValueStr = $oldValue ? '1' : '0';
                        } else {
                            $oldValueStr = (string)$oldValue;
                        }
                    }
                    
                    $newValueStr = null;
                    if ($value !== null && $value !== '') {
                        if (is_array($value)) {
                            $newValueStr = json_encode($value);
                        } elseif (is_object($value)) {
                            $newValueStr = json_encode($value);
                        } elseif (is_bool($value)) {
                            $newValueStr = $value ? '1' : '0';
                        } else {
                            $newValueStr = (string)$value;
                        }
                    }
                    
                    // Formater le message pour les budgets
                    $detailsMessage = null;
                    if (in_array($key, ['budget_estimatif', 'budget_valide'])) {
                        $oldFormatted = is_numeric($oldValue) ? number_format((float)$oldValue, 2, ',', ' ') . ' €' : ($oldValueStr ?? 'N/A');
                        $newFormatted = is_numeric($value) ? number_format((float)$value, 2, ',', ' ') . ' €' : ($newValueStr ?? 'N/A');
                        $detailsMessage = "Modification du {$key} : {$oldFormatted} → {$newFormatted}";
                    }
                    
                    HistoriqueOpportunite::log(
                        $opportunite->id,
                        'modification',
                        $key,
                        $oldValueStr,
                        $newValueStr,
                        $detailsMessage ? ['message' => $detailsMessage] : null
                    );
                }
            }

            // Synchroniser avec lead si nécessaire
            if ($opportunite->lead_id) {
                $this->synchroniserMontantsLead($opportunite);
            }

            return $opportunite->load(['lead', 'tiers', 'competitors']);
        });
    }

    /**
     * Supprimer une opportunité
     */
    public function deleteOpportunite(int $id)
    {
        $opportunite = Opportunite::findOrFail($id);

        HistoriqueOpportunite::log(
            $opportunite->id,
            'suppression',
            null,
            null,
            null,
            ['message' => 'Opportunité supprimée']
        );

        return $opportunite->delete();
    }

    /**
     * Créer une opportunité depuis un lead
     */
    public function createFromLead(int $leadId, array $additionalData = [])
    {
        return DB::transaction(function () use ($leadId, $additionalData) {
            $lead = Lead::findOrFail($leadId);

            // Déterminer le budget estimatif
            $budgetEstimatif = $additionalData['budget_estimatif'] ?? $lead->budget_estimatif ?? 0;

            $data = array_merge([
                'nom_opportunite' => $additionalData['nom_opportunite'] ?? "Opportunité - {$lead->nom_complet}",
                'lead_id' => $lead->id,
                'tiers_id' => $additionalData['tiers_id'] ?? $lead->tiers_id ?? null,
                'categorie_opportunite_id' => $additionalData['categorie_opportunite_id'] ?? null,
                'budget_estimatif' => $budgetEstimatif,
                'date_cloture_prevue' => $additionalData['date_cloture_prevue'] ?? now()->addMonth(),
                'etape_pipeline' => 'QUALIFIE',
                'probabilite' => 25.00,
                'priorite' => 'Moyenne',
            ], $additionalData);

            // Créer l'opportunité (created_by sera géré par createOpportunite)
            $opportunite = $this->createOpportunite($data);

            // Mettre à jour l'état du lead vers QUALIFIE si ce n'est pas déjà le cas ou mieux
            $etatsAvances = ['QUALIFIE', 'GAGNE'];
            if (!in_array($lead->etat_lead, $etatsAvances)) {
                $lead->update([
                    'etat_lead' => 'QUALIFIE',
                    'budget_estimatif' => $budgetEstimatif
                ]);
            } else {
                // Juste mettre à jour le budget si l'état est déjà avancé
                $lead->update([
                    'budget_estimatif' => $budgetEstimatif
                ]);
            }

            return $opportunite;
        });
    }

    /**
     * Changer l'étape du pipeline
     */
    public function changerEtapePipeline(int $id, string $nouvelleEtape, ?array $data = null)
    {
        $opportunite = Opportunite::findOrFail($id);
        $ancienneEtape = $opportunite->etape_pipeline;
        $payload = $data ?? [];

        // Définir la probabilité selon l'étape
        $probabilites = [
            'QUALIFIE' => 25,
            'PROPOSITION' => 50,
            'NEGOCIATION' => 75,
            'GAGNE' => 100,
            'PERDU' => 0,
            'STANDBY' => $opportunite->probabilite // Garder la probabilité actuelle
        ];

        $raisonNote = $payload['raison'] ?? null;
        $raisonGagneId = $payload['raison_gagne_id'] ?? null;
        $raisonPerteId = $payload['raison_perte_id'] ?? null;

        if ($nouvelleEtape === 'GAGNE' && empty($raisonGagneId)) {
            throw ValidationException::withMessages([
                'raison_gagne_id' => 'La raison de gain est obligatoire pour une opportunité gagnée.'
            ]);
        }

        if ($nouvelleEtape === 'PERDU' && empty($raisonPerteId)) {
            throw ValidationException::withMessages([
                'raison_perte_id' => 'La raison de perte est obligatoire pour une opportunité perdue.'
            ]);
        }

        $updateData = [
            'etape_pipeline' => $nouvelleEtape,
            'probabilite' => $probabilites[$nouvelleEtape] ?? $opportunite->probabilite,
        ];

        if ($nouvelleEtape === 'GAGNE') {
            $dateCloture = Carbon::parse($payload['date_cloture_reelle'] ?? $opportunite->date_cloture_reelle ?? now());
            $dateCreationRaw = $opportunite->date_creation ?? $opportunite->created_at ?? now();
            $dateCreation = $dateCreationRaw instanceof Carbon
                ? $dateCreationRaw
                : Carbon::parse($dateCreationRaw);
            if ($dateCloture->lt($dateCreation)) {
                $dateCloture = $dateCreation->copy();
            }

            $dateCloturePrevueRaw = $opportunite->date_cloture_prevue ?? $dateCloture;
            $dateCloturePrevue = $dateCloturePrevueRaw instanceof Carbon
                ? $dateCloturePrevueRaw
                : Carbon::parse($dateCloturePrevueRaw);
            if ($dateCloturePrevue->lt($dateCreation)) {
                $dateCloturePrevue = $dateCreation->copy();
            }

            $updateData['raison_gagne_id'] = $raisonGagneId;
            $updateData['raison_perte_id'] = null;
            $updateData['date_cloture_reelle'] = $dateCloture;
            $updateData['date_cloture_prevue'] = $dateCloturePrevue;
            $updateData['budget_valide'] = $payload['budget_valide'] ?? $opportunite->budget_valide ?? $opportunite->budget_estimatif;
        } else {
            $updateData['raison_gagne_id'] = null;
        }

        if ($nouvelleEtape === 'PERDU') {
            $updateData['raison_perte_id'] = $raisonPerteId;
            $updateData['raison_gagne_id'] = null;
        } elseif ($nouvelleEtape !== 'GAGNE') {
            $updateData['raison_perte_id'] = null;
        }

        // Nettoyer les attributs déjà traités pour éviter les collisions
        unset(
            $payload['raison_gagne_id'],
            $payload['raison_perte_id'],
            $payload['date_cloture_reelle'],
            $payload['budget_valide'],
            $payload['raison']
        );

        if (!empty($payload)) {
            $updateData = array_merge($updateData, $payload);
        }

        $opportunite->update($updateData);

        HistoriqueOpportunite::log(
            $opportunite->id,
            'changement_etape',
            'etape_pipeline',
            $ancienneEtape,
            $nouvelleEtape,
            array_filter([
                'probabilite' => $opportunite->probabilite,
                'raison_note' => $raisonNote,
                'raison_gagne_id' => $raisonGagneId,
                'raison_perte_id' => $raisonPerteId,
            ], static fn ($value) => $value !== null && $value !== '')
        );

        // Synchroniser avec lead si nécessaire
        if ($opportunite->lead_id) {
            $this->synchroniserMontantsLead($opportunite);
        }

        return $opportunite->fresh();
    }

    /**
     * Marquer une opportunité comme gagnée
     */
    public function gagnerOpportunite(int $id, array $data)
    {
        return DB::transaction(function () use ($id, $data) {
            $opportunite = Opportunite::findOrFail($id);
            $raisonGagneId = $data['raison_gagne_id'] ?? null;

            if (empty($raisonGagneId)) {
                throw ValidationException::withMessages([
                    'raison_gagne_id' => 'La raison de gain est obligatoire pour une opportunité gagnée.'
                ]);
            }

            $dateCloture = Carbon::parse($data['date_cloture_reelle'] ?? $opportunite->date_cloture_reelle ?? now());
            $dateCreationRaw = $opportunite->date_creation ?? $opportunite->created_at ?? now();
            $dateCreation = $dateCreationRaw instanceof Carbon
                ? $dateCreationRaw
                : Carbon::parse($dateCreationRaw);
            if ($dateCloture->lt($dateCreation)) {
                $dateCloture = $dateCreation->copy();
            }
            $dateCloturePrevueRaw = $opportunite->date_cloture_prevue ?? $dateCloture;
            $dateCloturePrevue = $dateCloturePrevueRaw instanceof Carbon
                ? $dateCloturePrevueRaw
                : Carbon::parse($dateCloturePrevueRaw);
            if ($dateCloturePrevue->lt($dateCreation)) {
                $dateCloturePrevue = $dateCreation->copy();
            }
            $budgetValide = $data['budget_valide'] ?? $opportunite->budget_valide ?? $opportunite->budget_estimatif;

            $opportunite->update([
                'etape_pipeline' => 'GAGNE',
                'probabilite' => 100,
                'date_cloture_reelle' => $dateCloture,
                'date_cloture_prevue' => $dateCloturePrevue,
                'budget_valide' => $budgetValide,
                'raison_gagne_id' => $raisonGagneId,
                'raison_perte_id' => null,
            ]);

            HistoriqueOpportunite::log(
                $opportunite->id,
                'gagne',
                'etape_pipeline',
                'PROPOSITION',
                'GAGNE',
                [
                    'budget_valide' => $opportunite->budget_valide,
                    'raison_gagne_id' => $raisonGagneId,
                ]
            );

            // Synchroniser avec le lead
            if ($opportunite->lead_id) {
                $lead = $opportunite->lead;
                $lead->budget_valide = $opportunite->budget_valide;
                $lead->raison_gagne_id = $raisonGagneId;
                $lead->raison_perte_id = null;
                $lead->save();
            }

            // Mettre à jour les stats des concurrents perdants
            foreach ($opportunite->competitors as $competitor) {
                if ($competitor->pivot->statut !== 'Vainqueur') {
                    $competitor->incrementerDefaites();
                }
            }

            return $opportunite->fresh();
        });
    }

    /**
     * Marquer une opportunité comme perdue
     */
    public function perdreOpportunite(int $id, string $motif, ?int $competitorId = null)
    {
        return DB::transaction(function () use ($id, $motif, $competitorId) {
            $opportunite = Opportunite::findOrFail($id);

            $opportunite->update([
                'etape_pipeline' => 'PERDU',
                'probabilite' => 0,
                'date_cloture_reelle' => now(),
                'raison_perte_id' => $motif, // Attention : $motif devrait être l'ID maintenant
                'competitor_choisi_id' => $competitorId,
                'raison_gagne_id' => null,
            ]);

            HistoriqueOpportunite::log(
                $opportunite->id,
                'perdu',
                'etape_pipeline',
                null,
                'PERDU',
                [
                    'raison_perte_id' => $motif,
                    'competitor_id' => $competitorId
                ]
            );

            // Mettre à jour les stats du concurrent gagnant
            if ($competitorId) {
                $competitor = $opportunite->competitorChoisi;
                $competitor->incrementerVictoires($opportunite->budget_estimatif);
            }

            return $opportunite->fresh();
        });
    }

    /**
     * Calculer le score de priorité
     */
    public function calculerScore(int $id): int
    {
        $opportunite = Opportunite::findOrFail($id);

        $score = 0;

        // Score selon le budget (max 40 points)
        if ($opportunite->budget_estimatif >= 100000) {
            $score += 40;
        } elseif ($opportunite->budget_estimatif >= 50000) {
            $score += 30;
        } elseif ($opportunite->budget_estimatif >= 10000) {
            $score += 20;
        } else {
            $score += 10;
        }

        // Score selon la probabilité (max 30 points)
        $score += ($opportunite->probabilite / 100) * 30;

        // Score selon la priorité (max 20 points)
        $prioriteScores = [
            'Critique' => 20,
            'Haute' => 15,
            'Moyenne' => 10,
            'Basse' => 5,
        ];
        $score += $prioriteScores[$opportunite->priorite] ?? 10;

        // Score selon la date de clôture (max 10 points)
        $joursRestants = now()->diffInDays($opportunite->date_cloture_prevue, false);
        if ($joursRestants < 0) {
            $score += 10; // Urgent - date dépassée
        } elseif ($joursRestants < 30) {
            $score += 8;
        } elseif ($joursRestants < 90) {
            $score += 5;
        } else {
            $score += 2;
        }

        $opportunite->update(['score_priorite' => $score]);

        return $score;
    }

    /**
     * Obtenir les statistiques
     *
     * Optimisé : ~40 requêtes séparées → 9 requêtes SQL agrégées.
     * Aucun ->get() chargant tous les enregistrements en mémoire PHP.
     */
    public function getStatistiques(array $filters = []): array
    {
        $query = Opportunite::query();

        // Appliquer les filtres de période
        if (isset($filters['periode'])) {
            $now = Carbon::now();

            switch ($filters['periode']) {
                case 'today':
                    $query->whereDate('created_at', $now->toDateString());
                    break;
                case 'week':
                    $query->whereBetween('created_at', [$now->startOfWeek(), $now->endOfWeek()]);
                    break;
                case 'month':
                    $query->whereMonth('created_at', $now->month)
                          ->whereYear('created_at', $now->year);
                    break;
                case 'year':
                    $query->whereYear('created_at', $now->year);
                    break;
                case 'last_year':
                    $query->whereYear('created_at', $now->subYear()->year);
                    break;
                case 'custom':
                    if (isset($filters['date_debut'])) {
                        $query->where('created_at', '>=', $filters['date_debut']);
                    }
                    if (isset($filters['date_fin'])) {
                        $query->where('created_at', '<=', $filters['date_fin']);
                    }
                    break;
            }
        } elseif (isset($filters['date_debut']) || isset($filters['date_fin'])) {
            if (isset($filters['date_debut'])) {
                $query->where('created_at', '>=', $filters['date_debut']);
            }
            if (isset($filters['date_fin'])) {
                $query->where('created_at', '<=', $filters['date_fin']);
            }
        }

        $today   = Carbon::today()->toDateString();
        $in7Days = Carbon::today()->addDays(7)->toDateString();

        // ═══════════════════════════════════════════════════════════════
        // REQUÊTE 1 – Tous les agrégats scalaires en une seule passe SQL
        // ═══════════════════════════════════════════════════════════════
        $agg = (clone $query)->selectRaw("
            COUNT(*) AS total,
            SUM(CASE WHEN etape_pipeline = 'GAGNE' THEN 1 ELSE 0 END) AS gagnees,
            SUM(CASE WHEN etape_pipeline = 'PERDU' THEN 1 ELSE 0 END) AS perdues,
            SUM(CASE WHEN etape_pipeline NOT IN ('GAGNE','PERDU') THEN 1 ELSE 0 END) AS actives,
            SUM(CASE WHEN etape_pipeline = 'STANDBY' THEN 1 ELSE 0 END) AS nb_standby,

            COALESCE(SUM(budget_estimatif), 0) AS ca_total,
            COALESCE(SUM(CASE WHEN etape_pipeline NOT IN ('GAGNE','PERDU')
                              THEN budget_estimatif * probabilite / 100 ELSE 0 END), 0) AS ca_pondere,
            COALESCE(SUM(CASE WHEN etape_pipeline = 'GAGNE' THEN budget_valide ELSE 0 END), 0) AS ca_gagne,
            COALESCE(SUM(CASE WHEN etape_pipeline = 'PERDU' THEN budget_estimatif ELSE 0 END), 0) AS ca_perdu,
            COALESCE(SUM(CASE WHEN etape_pipeline = 'STANDBY' THEN budget_estimatif ELSE 0 END), 0) AS ca_standby,

            COALESCE(AVG(probabilite), 0) AS probabilite_moyenne,
            COALESCE(AVG(budget_estimatif), 0) AS budget_moyen,
            COALESCE(AVG(CASE WHEN etape_pipeline = 'GAGNE' THEN budget_valide END), 0) AS ticket_moyen_gagne,
            COALESCE(AVG(CASE WHEN etape_pipeline = 'PERDU' THEN budget_estimatif END), 0) AS ticket_moyen_perdu,
            COALESCE(AVG(CASE WHEN etape_pipeline = 'GAGNE' THEN budget_valide - budget_estimatif END), 0) AS ecart_budget_moyen,

            COALESCE(SUM(CASE WHEN probabilite > 75 THEN budget_estimatif ELSE 0 END), 0) AS ca_haute_probabilite,
            COALESCE(SUM(CASE WHEN probabilite BETWEEN 50 AND 75 THEN budget_estimatif ELSE 0 END), 0) AS ca_moyenne_probabilite,
            COALESCE(SUM(CASE WHEN probabilite < 50 THEN budget_estimatif ELSE 0 END), 0) AS ca_faible_probabilite,

            COALESCE(SUM(nombre_activite_planifie), 0) AS activites_planifiees,
            COALESCE(SUM(nombre_activite_realise), 0) AS activites_realisees,
            COALESCE(SUM(nombre_relance_planifie), 0) AS relances_planifiees,
            COALESCE(SUM(nombre_relance_realise), 0) AS relances_realisees,
            COALESCE(SUM(nombre_proposition_effectuee), 0) AS propositions_effectuees,

            SUM(CASE WHEN etape_pipeline NOT IN ('GAGNE','PERDU') AND date_cloture_prevue < ? THEN 1 ELSE 0 END) AS opportunites_risque,
            SUM(CASE WHEN etape_pipeline NOT IN ('GAGNE','PERDU') AND date_cloture_prevue BETWEEN ? AND ? THEN 1 ELSE 0 END) AS opportunites_urgentes,

            SUM(CASE WHEN lead_id IS NOT NULL THEN 1 ELSE 0 END) AS total_lead,
            SUM(CASE WHEN lead_id IS NULL AND tiers_id IS NOT NULL THEN 1 ELSE 0 END) AS total_tiers,
            SUM(CASE WHEN lead_id IS NOT NULL AND etape_pipeline = 'GAGNE' THEN 1 ELSE 0 END) AS gagnees_lead,
            SUM(CASE WHEN lead_id IS NULL AND tiers_id IS NOT NULL AND etape_pipeline = 'GAGNE' THEN 1 ELSE 0 END) AS gagnees_tiers,
            COALESCE(AVG(CASE WHEN lead_id IS NOT NULL THEN budget_estimatif END), 0) AS budget_moyen_lead,
            COALESCE(AVG(CASE WHEN lead_id IS NULL AND tiers_id IS NOT NULL THEN budget_estimatif END), 0) AS budget_moyen_tiers,
            COALESCE(AVG(CASE WHEN lead_id IS NOT NULL AND etape_pipeline = 'GAGNE' THEN budget_valide END), 0) AS budget_valide_moyen_lead,
            COALESCE(AVG(CASE WHEN lead_id IS NULL AND tiers_id IS NOT NULL AND etape_pipeline = 'GAGNE' THEN budget_valide END), 0) AS budget_valide_moyen_tiers,

            COALESCE(AVG(CASE WHEN etape_pipeline IN ('GAGNE','PERDU') AND date_cloture_reelle IS NOT NULL
                              THEN DATEDIFF(date_cloture_reelle, created_at) END), 0) AS duree_moyenne_cycle
        ", [$today, $today, $in7Days])->first();

        // Extraire les scalaires
        $total    = (int)   ($agg->total ?? 0);
        $gagnees  = (int)   ($agg->gagnees ?? 0);
        $perdues  = (int)   ($agg->perdues ?? 0);
        $actives  = (int)   ($agg->actives ?? 0);
        $nbStandby = (int)  ($agg->nb_standby ?? 0);
        $enCours  = $total - $gagnees - $perdues;

        $caTotal    = round((float) ($agg->ca_total ?? 0), 2);
        $caPondere  = round((float) ($agg->ca_pondere ?? 0), 2);
        $caGagne    = round((float) ($agg->ca_gagne ?? 0), 2);
        $caPerdu    = round((float) ($agg->ca_perdu ?? 0), 2);
        $caStandby  = round((float) ($agg->ca_standby ?? 0), 2);

        $probabiliteMoyenne   = round((float) ($agg->probabilite_moyenne ?? 0), 2);
        $budgetMoyen          = round((float) ($agg->budget_moyen ?? 0), 2);
        $ticketMoyenGagne     = round((float) ($agg->ticket_moyen_gagne ?? 0), 2);
        $ticketMoyenPerdu     = round((float) ($agg->ticket_moyen_perdu ?? 0), 2);
        $budgetFinalMoyen     = $ticketMoyenGagne;
        $ecartBudgetMoyen     = round((float) ($agg->ecart_budget_moyen ?? 0), 2);
        $dureeMoyenneCycle    = round((float) ($agg->duree_moyenne_cycle ?? 0), 1);

        $caHauteProbabilite   = round((float) ($agg->ca_haute_probabilite ?? 0), 2);
        $caMoyenneProbabilite = round((float) ($agg->ca_moyenne_probabilite ?? 0), 2);
        $caFaibleProbabilite  = round((float) ($agg->ca_faible_probabilite ?? 0), 2);

        $activitesPlanifiees    = (int) ($agg->activites_planifiees ?? 0);
        $activitesRealisees     = (int) ($agg->activites_realisees ?? 0);
        $relancesPlanifiees     = (int) ($agg->relances_planifiees ?? 0);
        $relancesRealisees      = (int) ($agg->relances_realisees ?? 0);
        $propositionsEffectuees = (int) ($agg->propositions_effectuees ?? 0);

        $opportunitesRisque   = (int) ($agg->opportunites_risque ?? 0);
        $opportunitesUrgentes = (int) ($agg->opportunites_urgentes ?? 0);

        $totalLead    = (int) ($agg->total_lead ?? 0);
        $totalTiers   = (int) ($agg->total_tiers ?? 0);
        $gagneesLead  = (int) ($agg->gagnees_lead ?? 0);
        $gagneesTiers = (int) ($agg->gagnees_tiers ?? 0);

        $budgetMoyenLead       = round((float) ($agg->budget_moyen_lead ?? 0), 2);
        $budgetMoyenTiers      = round((float) ($agg->budget_moyen_tiers ?? 0), 2);
        $budgetFinalMoyenLead  = round((float) ($agg->budget_valide_moyen_lead ?? 0), 2);
        $budgetFinalMoyenTiers = round((float) ($agg->budget_valide_moyen_tiers ?? 0), 2);

        $tauxConversion = $total > 0 ? round($gagnees / $total * 100, 2) : 0;
        $tauxPerte      = $total > 0 ? round($perdues / $total * 100, 2) : 0;
        $tauxAttrition  = $tauxPerte;
        $tauxEnCours    = $total > 0 ? round($enCours / $total * 100, 2) : 0;

        $tauxRealisationActivites = $activitesPlanifiees > 0
            ? round($activitesRealisees / $activitesPlanifiees * 100, 2) : 0;
        $tauxRealisationRelances = $relancesPlanifiees > 0
            ? round($relancesRealisees / $relancesPlanifiees * 100, 2) : 0;

        $tauxConversionLead  = $totalLead  > 0 ? round($gagneesLead  / $totalLead  * 100, 2) : 0;
        $tauxConversionTiers = $totalTiers > 0 ? round($gagneesTiers / $totalTiers * 100, 2) : 0;

        // ═══════════════════════════════════════════════════════════════
        // REQUÊTE 2 – Répartition par étape (count + budget)
        // ═══════════════════════════════════════════════════════════════
        $etapeRows = (clone $query)
            ->selectRaw("etape_pipeline,
                         COUNT(*) AS nb,
                         COALESCE(SUM(budget_estimatif), 0) AS budget")
            ->groupBy('etape_pipeline')
            ->get()
            ->keyBy('etape_pipeline');

        $parEtape = [];
        $budgetParEtape = [];
        foreach (['QUALIFIE', 'PROPOSITION', 'NEGOCIATION', 'GAGNE', 'PERDU', 'STANDBY'] as $etape) {
            $row = $etapeRows[$etape] ?? null;
            $parEtape[$etape]       = $row ? (int) $row->nb : 0;
            $budgetParEtape[$etape] = $row ? round((float) $row->budget, 2) : 0;
        }
        // Cohérence avec les agrégats déjà calculés
        $budgetParEtape['GAGNE'] = $caGagne;
        $budgetParEtape['PERDU'] = $caPerdu;

        // ═══════════════════════════════════════════════════════════════
        // REQUÊTE 3 – Répartition par priorité (count + budget)
        // ═══════════════════════════════════════════════════════════════
        $prioriteRows = (clone $query)
            ->selectRaw("priorite, COUNT(*) AS nb, COALESCE(SUM(budget_estimatif), 0) AS budget")
            ->groupBy('priorite')
            ->get()
            ->keyBy('priorite');

        $parPriorite = [];
        $budgetParPriorite = [];
        foreach (['HAUTE', 'MOYENNE', 'FAIBLE'] as $priorite) {
            $row = $prioriteRows[$priorite] ?? null;
            $parPriorite[$priorite]       = $row ? (int) $row->nb : 0;
            $budgetParPriorite[$priorite] = $row ? round((float) $row->budget, 2) : 0;
        }

        // ═══════════════════════════════════════════════════════════════
        // REQUÊTE 4 – Répartition par catégorie d'opportunité
        // ═══════════════════════════════════════════════════════════════
        $categorieRows = (clone $query)
            ->selectRaw("categorie_opportunite_id,
                         COUNT(*) AS nb,
                         COALESCE(SUM(budget_estimatif), 0) AS budget")
            ->groupBy('categorie_opportunite_id')
            ->get();

        $categorieIds = $categorieRows->pluck('categorie_opportunite_id')->filter()->values()->toArray();
        $categorieNames = \Asnec\Crm\App\Models\CategorieOpportunite::whereIn('id', $categorieIds)
            ->select('id', 'name')
            ->get()
            ->keyBy('id');

        $parCategorie      = $categorieRows->mapWithKeys(fn($r) => [(string)($r->categorie_opportunite_id ?? 'null') => (int) $r->nb]);
        $budgetParCategorie = $categorieRows->mapWithKeys(fn($r) => [(string)($r->categorie_opportunite_id ?? 'null') => round((float) $r->budget, 2)]);

        $parType      = ['par_categorie'      => $parCategorie];
        $budgetParType = ['budget_par_categorie' => $budgetParCategorie];

        // Valeur totale du pipeline (opportunités ouvertes : non gagnées, non perdues)
        $caOuvert = ($budgetParEtape['QUALIFIE'] ?? 0) + ($budgetParEtape['PROPOSITION'] ?? 0)
            + ($budgetParEtape['NEGOCIATION'] ?? 0) + ($budgetParEtape['STANDBY'] ?? 0);

        // ═══════════════════════════════════════════════════════════════
        // REQUÊTE 5 – CA par type d'opportunité
        // ═══════════════════════════════════════════════════════════════
        $typeOppRows = (clone $query)
            ->selectRaw("type_opportunite,
                         COUNT(*) AS total,
                         COALESCE(SUM(budget_estimatif), 0) AS ca_estime,
                         COALESCE(SUM(CASE WHEN etape_pipeline = 'GAGNE' THEN budget_valide ELSE 0 END), 0) AS ca_gagne")
            ->groupBy('type_opportunite')
            ->get()
            ->keyBy('type_opportunite');

        $typesOpp = ['Nouveau client', 'Upsell', 'Cross-sell', 'Renouvellement'];
        $caParTypeOpp = [];
        foreach ($typesOpp as $type) {
            $row = $typeOppRows[$type] ?? null;
            $caParTypeOpp[] = [
                'type'      => $type,
                'total'     => $row ? (int)   $row->total    : 0,
                'ca_estime' => $row ? round((float) $row->ca_estime, 2) : 0,
                'ca_gagne'  => $row ? round((float) $row->ca_gagne,  2) : 0,
            ];
        }

        // ═══════════════════════════════════════════════════════════════
        // REQUÊTE 6 – Tranches de montant (budget_estimatif)
        // ═══════════════════════════════════════════════════════════════
        $tranchesRows = (clone $query)
            ->selectRaw("
                CASE
                    WHEN budget_estimatif < 10000  THEN '< 10 000'
                    WHEN budget_estimatif < 50000  THEN '10 000 - 50 000'
                    WHEN budget_estimatif < 100000 THEN '50 000 - 100 000'
                    ELSE '> 100 000'
                END AS tranche,
                COUNT(*) AS total,
                COALESCE(SUM(budget_estimatif), 0) AS ca
            ")
            ->groupBy('tranche')
            ->get()
            ->keyBy('tranche');

        $tranchesMontant = [];
        foreach (['< 10 000', '10 000 - 50 000', '50 000 - 100 000', '> 100 000'] as $label) {
            $row = $tranchesRows[$label] ?? null;
            $tranchesMontant[] = [
                'tranche' => $label,
                'total'   => $row ? (int) $row->total : 0,
                'ca'      => $row ? round((float) $row->ca, 2) : 0,
            ];
        }

        // ═══════════════════════════════════════════════════════════════
        // REQUÊTE 7 – Raisons de perte (top 5, par nombre)
        // ═══════════════════════════════════════════════════════════════
        $raisonsPerte = (clone $query)->perdues()
            ->whereNotNull('raison_perte_id')
            ->where('raison_perte_id', '>', 0)
            ->with('raisonPerte:id,name')
            ->select('raison_perte_id', DB::raw('count(*) as total'))
            ->groupBy('raison_perte_id')
            ->orderByDesc('total')
            ->limit(5)
            ->get()
            ->map(fn($item) => [
                'raison_id'  => $item->raison_perte_id,
                'raison_nom' => $item->raisonPerte->name ?? 'Non définie',
                'total'      => $item->total,
            ]);

        // ═══════════════════════════════════════════════════════════════
        // REQUÊTE 8 – CA perdu par raison de perte (top 5, par montant)
        // ═══════════════════════════════════════════════════════════════
        $caPerduParRaison = (clone $query)->perdues()
            ->whereNotNull('raison_perte_id')
            ->where('raison_perte_id', '>', 0)
            ->with('raisonPerte:id,name')
            ->select('raison_perte_id', DB::raw('count(*) as total'), DB::raw('sum(budget_estimatif) as ca_perdu'))
            ->groupBy('raison_perte_id')
            ->orderByDesc('ca_perdu')
            ->limit(5)
            ->get()
            ->map(fn($item) => [
                'raison_id'  => $item->raison_perte_id,
                'raison_nom' => optional($item->raisonPerte)->name ?? 'Non définie',
                'total'      => $item->total,
                'ca_perdu'   => round($item->ca_perdu ?? 0, 2),
            ]);

        // ═══════════════════════════════════════════════════════════════
        // REQUÊTE 9 – Forecast par mois de clôture prévue (6 mois)
        // ═══════════════════════════════════════════════════════════════
        $forecastParMois = (clone $query)->actives()
            ->whereNotNull('date_cloture_prevue')
            ->where('date_cloture_prevue', '>=', Carbon::today())
            ->where('date_cloture_prevue', '<=', Carbon::today()->addMonths(6))
            ->selectRaw("
                DATE_FORMAT(date_cloture_prevue, '%Y-%m') AS mois_key,
                COALESCE(SUM(budget_estimatif), 0) AS ca_brut,
                COALESCE(SUM(budget_estimatif * probabilite / 100), 0) AS ca_pondere,
                COUNT(*) AS nombre
            ")
            ->groupBy('mois_key')
            ->orderBy('mois_key')
            ->get()
            ->map(fn($row) => [
                'mois_key'   => $row->mois_key,
                'mois_label' => Carbon::parse($row->mois_key . '-01')->locale('fr')->isoFormat('MMM YYYY'),
                'ca_brut'    => round((float) $row->ca_brut, 2),
                'ca_pondere' => round((float) $row->ca_pondere, 2),
                'nombre'     => (int) $row->nombre,
            ])
            ->values();

        return [
            // Indicateurs de base
            'total'           => $total,
            'gagnees'         => $gagnees,
            'perdues'         => $perdues,
            'en_cours'        => $enCours,
            'actives'         => $actives,
            'ca_total'        => $caTotal,
            'ca_pondere'      => $caPondere,
            'ca_ouvert'       => round($caOuvert, 2),
            'ca_gagne'        => $caGagne,
            'ca_perdu'        => $caPerdu,
            'taux_conversion' => $tauxConversion,
            'taux_perte'      => $tauxPerte,
            'taux_attrition'  => $tauxAttrition,
            'taux_en_cours'   => $tauxEnCours,

            // Performance pipeline
            'par_etape'              => $parEtape,
            'budget_par_etape'       => $budgetParEtape,
            'duree_moyenne_cycle'    => $dureeMoyenneCycle,
            'budget_moyen'           => $budgetMoyen,
            'budget_valide_moyen'    => $budgetFinalMoyen,
            'ticket_moyen_gagne'     => $ticketMoyenGagne,
            'ticket_moyen_perdu'     => $ticketMoyenPerdu,
            'ecart_budget_moyen'     => $ecartBudgetMoyen,
            'par_priorite'           => $parPriorite,
            'budget_par_priorite'    => $budgetParPriorite,
            'opportunites_risque'    => $opportunitesRisque,
            'opportunites_urgentes'  => $opportunitesUrgentes,
            'par_type'               => $parType,
            'budget_par_type'        => $budgetParType,
            'probabilite_moyenne'    => $probabiliteMoyenne,
            'ca_haute_probabilite'   => $caHauteProbabilite,
            'ca_moyenne_probabilite' => $caMoyenneProbabilite,
            'ca_faible_probabilite'  => $caFaibleProbabilite,

            // Activités & relances
            'activites_planifiees'       => $activitesPlanifiees,
            'activites_realisees'        => $activitesRealisees,
            'taux_realisation_activites' => $tauxRealisationActivites,
            'relances_planifiees'        => $relancesPlanifiees,
            'relances_realisees'         => $relancesRealisees,
            'taux_realisation_relances'  => $tauxRealisationRelances,
            'propositions_effectuees'    => $propositionsEffectuees,

            // Raisons de perte
            'raisons_perte' => $raisonsPerte,

            // Lead vs Tiers
            'total_lead'              => $totalLead,
            'total_tiers'             => $totalTiers,
            'gagnees_lead'            => $gagneesLead,
            'gagnees_tiers'           => $gagneesTiers,
            'taux_conversion_lead'    => $tauxConversionLead,
            'taux_conversion_tiers'   => $tauxConversionTiers,
            'budget_moyen_lead'       => $budgetMoyenLead,
            'budget_moyen_tiers'      => $budgetMoyenTiers,
            'budget_valide_moyen_lead'  => $budgetFinalMoyenLead,
            'budget_valide_moyen_tiers' => $budgetFinalMoyenTiers,

            // Analyse financière
            'tranches_montant'    => $tranchesMontant,
            'ca_par_type_opp'     => $caParTypeOpp,
            'ca_perdu_par_raison' => $caPerduParRaison,
            'forecast_par_mois'   => $forecastParMois,
            'ca_standby'          => $caStandby,
            'nb_standby'          => $nbStandby,
        ];
    }

    /**
     * Obtenir les opportunités d'un lead
     */
    public function getOpportunitesParLead(int $leadId)
    {
        return Opportunite::where('lead_id', $leadId)
            ->with(['tiers', 'competitors'])
            ->orderBy('created_at', 'desc')
            ->get();
    }

    /**
     * Obtenir les opportunités d'un tiers
     */
    public function getOpportunitesParTiers(int $tiersId)
    {
        return Opportunite::where('tiers_id', $tiersId)
            ->with(['lead', 'competitors'])
            ->orderBy('created_at', 'desc')
            ->get();
    }

    /**
     * Ajouter un concurrent
     */
    public function ajouterCompetitor(int $opportuniteId, int $competitorId, array $pivotData = [])
    {
        $opportunite = Opportunite::findOrFail($opportuniteId);
        
        // Récupérer le concurrent pour obtenir son nom
        $competitor = \Asnec\Crm\App\Models\Competitor::find($competitorId);
        $competitorName = $competitor ? $competitor->nom_concurrent : "Concurrent #{$competitorId}";
        
        $opportunite->competitors()->attach($competitorId, array_merge([
            'date_identification' => now(),
            'statut' => 'En compétition',
        ], $pivotData));

        $description = "Concurrent ajouté : {$competitorName}";
        if (isset($pivotData['statut'])) {
            $description .= " - Statut : {$pivotData['statut']}";
        }
        if (isset($pivotData['niveau_menace'])) {
            $description .= " - Niveau de menace : {$pivotData['niveau_menace']}";
        }

        HistoriqueOpportunite::log(
            $opportuniteId,
            'ajout_concurrent',
            null,
            null,
            null,
            [
                'competitor_id' => $competitorId,
                'competitor_name' => $competitorName,
                'description' => $description,
                'statut' => $pivotData['statut'] ?? 'En compétition',
                'niveau_menace' => $pivotData['niveau_menace'] ?? null,
            ]
        );

        return $opportunite->fresh(['competitors']);
    }

    /**
     * Retirer un concurrent
     */
    public function retirerCompetitor(int $opportuniteId, int $competitorId)
    {
        $opportunite = Opportunite::findOrFail($opportuniteId);
        
        // Récupérer le concurrent pour obtenir son nom avant de le retirer
        $competitor = \Asnec\Crm\App\Models\Competitor::find($competitorId);
        $competitorName = $competitor ? $competitor->nom_concurrent : "Concurrent #{$competitorId}";
        
        $opportunite->competitors()->detach($competitorId);

        $description = "Concurrent retiré : {$competitorName}";

        HistoriqueOpportunite::log(
            $opportuniteId,
            'retrait_concurrent',
            null,
            null,
            null,
            [
                'competitor_id' => $competitorId,
                'competitor_name' => $competitorName,
                'description' => $description,
            ]
        );

        return $opportunite->fresh(['competitors']);
    }

    /**
     * Mettre à jour un concurrent
     */
    public function updateCompetitor(int $opportuniteId, int $competitorId, array $pivotData)
    {
        $opportunite = Opportunite::findOrFail($opportuniteId);
        $opportunite->competitors()->updateExistingPivot($competitorId, $pivotData);

        return $opportunite->fresh(['competitors']);
    }

    /**
     * Obtenir l'historique
     */
    public function getHistorique(int $id)
    {
        return HistoriqueOpportunite::where('opportunite_id', $id)
            ->with('user')
            ->orderBy('created_at', 'desc')
            ->get();
    }

    /**
     * Synchroniser les montants avec le lead
     */
    private function synchroniserMontantsLead(Opportunite $opportunite): void
    {
        if (!$opportunite->lead_id) {
            return;
        }

        $lead = $opportunite->lead;

        // Synchroniser budget estimatif
        $lead->budget_estimatif = $opportunite->budget_estimatif;

        // Synchroniser budget validé si opportunité gagnée
        if ($opportunite->etape_pipeline === 'GAGNE' && $opportunite->budget_valide) {
            $lead->budget_valide = $opportunite->budget_valide;
        }

        $lead->save();
    }

    /**
     * Générer un code unique pour l'opportunité
     */
    private function generateUniqueCode(): string
    {
        return CrmCode::opportunite();
        
            // Extraire le numéro du code (format: OPP-2025-00123)
        
    }

    private function isDuplicateOpportuniteCodeException(QueryException $e): bool
    {
        $errorCode = $e->errorInfo[1] ?? null;
        $message = $e->getMessage();

        return $errorCode === 1062
            && is_string($message)
            && str_contains($message, 'opportunites_code_opportunite_unique');
    }
}
