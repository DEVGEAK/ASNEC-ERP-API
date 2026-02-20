<?php

namespace Asnec\Crm\App\Services;

use App\Traits\AuthUserTrait;
use Asnec\Crm\App\Interfaces\IOpportuniteService;
use Asnec\Crm\App\Models\Opportunite;
use Asnec\Crm\App\Models\Lead;
use Asnec\Crm\App\Models\HistoriqueOpportunite;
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
        if (!empty($filters['search'])) {
            $search = $filters['search'];
            $query->where(function ($q) use ($search) {
                $q->where('nom_opportunite', 'LIKE', "%{$search}%")
                  ->orWhere('code_opportunite', 'LIKE', "%{$search}%")
                  ->orWhereHas('tiers', function ($q) use ($search) {
                      $q->where('raison_sociale', 'LIKE', "%{$search}%")
                        ->orWhere('nom', 'LIKE', "%{$search}%")
                        ->orWhere('prenom', 'LIKE', "%{$search}%")
                        ->orWhere('code_tiers', 'LIKE', "%{$search}%");
                  })
                  ->orWhereHas('lead', function ($q) use ($search) {
                      $q->where('nom_complet', 'LIKE', "%{$search}%")
                        ->orWhere('entreprise', 'LIKE', "%{$search}%");
                  });
            });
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
            if (!isset($data['code_opportunite'])) {
                $data['code_opportunite'] = $this->generateUniqueCode();
            }

            // Ajouter l'utilisateur qui crée
            $data['created_by'] = $this->getAuthenticatedUserId();

            // Créer l'opportunité
            // L'observer gérera automatiquement :
            // - La création de l'historique
            // - La synchronisation avec le lead
            $opportunite = Opportunite::create($data);

            // Charger les relations sans createdBy/updatedBy pour éviter l'erreur SQL
            // (les colonnes nom, prenom n'existent pas dans users, elles sont dans agents->personne)
            return $opportunite->load(['lead', 'tiers', 'competitors']);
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
            // Fallback si seulement les dates sont fournies
            if (isset($filters['date_debut'])) {
                $query->where('created_at', '>=', $filters['date_debut']);
            }
            if (isset($filters['date_fin'])) {
                $query->where('created_at', '<=', $filters['date_fin']);
            }
        }

        // Statistiques de base
        $total = (clone $query)->count();
        $gagnees = (clone $query)->where('etape_pipeline', 'GAGNE')->count();
        $perdues = (clone $query)->where('etape_pipeline', 'PERDU')->count();
        $actives = (clone $query)->actives()->count();

        $caTotal = (clone $query)->sum('budget_estimatif');
        $caPondere = (clone $query)->actives()->get()->sum('budget_pondere');
        $caGagne = (clone $query)->gagnees()->sum('budget_valide');
        $caPerdu = (clone $query)->perdues()->sum('budget_estimatif');
        $enCours = $total - $gagnees - $perdues;

        $tauxConversion = $total > 0 ? ($gagnees / $total) * 100 : 0;
        $tauxPerte = $total > 0 ? ($perdues / $total) * 100 : 0;
        $tauxAttrition = $tauxPerte; // Alias professionnel
        $tauxEnCours = $total > 0 ? ($enCours / $total) * 100 : 0;

        // 10. Répartition par étape
        $parEtape = [
            'QUALIFIE' => (clone $query)->where('etape_pipeline', 'QUALIFIE')->count(),
            'PROPOSITION' => (clone $query)->where('etape_pipeline', 'PROPOSITION')->count(),
            'NEGOCIATION' => (clone $query)->where('etape_pipeline', 'NEGOCIATION')->count(),
            'GAGNE' => $gagnees,
            'PERDU' => $perdues,
            'STANDBY' => (clone $query)->where('etape_pipeline', 'STANDBY')->count(),
        ];

        // Budget par étape
        $budgetParEtape = [
            'QUALIFIE' => (clone $query)->where('etape_pipeline', 'QUALIFIE')->sum('budget_estimatif'),
            'PROPOSITION' => (clone $query)->where('etape_pipeline', 'PROPOSITION')->sum('budget_estimatif'),
            'NEGOCIATION' => (clone $query)->where('etape_pipeline', 'NEGOCIATION')->sum('budget_estimatif'),
            'GAGNE' => $caGagne,
            'PERDU' => $caPerdu,
            'STANDBY' => (clone $query)->where('etape_pipeline', 'STANDBY')->sum('budget_estimatif'),
        ];

        // 11. Vélocité du pipeline
        $opportunitesCloses = (clone $query)->whereIn('etape_pipeline', ['GAGNE', 'PERDU'])
            ->whereNotNull('date_cloture_reelle')->get();

        $dureeMoyenneCycle = 0;
        if ($opportunitesCloses->count() > 0) {
            $totalJours = $opportunitesCloses->sum(function($opp) {
                return Carbon::parse($opp->date_cloture_reelle)->diffInDays($opp->created_at);
            });
            $dureeMoyenneCycle = round($totalJours / $opportunitesCloses->count(), 1);
        }

        // 13. Valeur moyenne
        $budgetMoyen = $total > 0 ? round($caTotal / $total, 2) : 0;
        $budgetFinalMoyen = $gagnees > 0 ? round($caGagne / $gagnees, 2) : 0;

        // 14. Ticket moyen gagné vs perdu
        $ticketMoyenGagne = $gagnees > 0 ? round($caGagne / $gagnees, 2) : 0;
        $ticketMoyenPerdu = $perdues > 0 ? round($caPerdu / $perdues, 2) : 0;

        // 15. Écart budget
        $opportunitesGagnees = (clone $query)->gagnees()->get();
        $ecartBudgetMoyen = 0;
        if ($opportunitesGagnees->count() > 0) {
            $totalEcart = $opportunitesGagnees->sum(function($opp) {
                return ($opp->budget_valide - $opp->budget_estimatif);
            });
            $ecartBudgetMoyen = round($totalEcart / $opportunitesGagnees->count(), 2);
        }

        // 16. Répartition par priorité
        $parPriorite = [
            'HAUTE' => (clone $query)->where('priorite', 'HAUTE')->count(),
            'MOYENNE' => (clone $query)->where('priorite', 'MOYENNE')->count(),
            'FAIBLE' => (clone $query)->where('priorite', 'FAIBLE')->count(),
        ];

        $budgetParPriorite = [
            'HAUTE' => (clone $query)->where('priorite', 'HAUTE')->sum('budget_estimatif'),
            'MOYENNE' => (clone $query)->where('priorite', 'MOYENNE')->sum('budget_estimatif'),
            'FAIBLE' => (clone $query)->where('priorite', 'FAIBLE')->sum('budget_estimatif'),
        ];

        // 18. Opportunités à risque
        $aujourdhui = Carbon::today();
        $opportunitesRisque = (clone $query)->actives()
            ->where('date_cloture_prevue', '<', $aujourdhui)
            ->count();

        $opportunitesUrgentes = (clone $query)->actives()
            ->whereBetween('date_cloture_prevue', [$aujourdhui, $aujourdhui->copy()->addDays(7)])
            ->count();

        // 21. Répartition par type
        $parType = [
            // Statistiques par catégorie d'opportunité (via relation)
            'par_categorie' => (clone $query)->with('categorieOpportunite:id,name')
                ->get()
                ->groupBy('categorie_opportunite_id')
                ->map(function ($group) {
                    return $group->count();
                }),
        ];

        $budgetParType = [
            // Budget par catégorie d'opportunité (via relation)
            'budget_par_categorie' => (clone $query)->with('categorieOpportunite:id,name')
                ->get()
                ->groupBy('categorie_opportunite_id')
                ->map(function ($group) {
                    return $group->sum('budget_estimatif');
                }),
        ];

        // 24. Probabilité moyenne
        $probabiliteMoyenne = (clone $query)->avg('probabilite') ?? 0;

        // 25. CA attendu par probabilité
        $caHauteProbabilite = (clone $query)->where('probabilite', '>', 75)->sum('budget_estimatif');
        $caMoyenneProbabilite = (clone $query)->whereBetween('probabilite', [50, 75])->sum('budget_estimatif');
        $caFaibleProbabilite = (clone $query)->where('probabilite', '<', 50)->sum('budget_estimatif');

        // 28-30. Indicateurs d'activité
        $activitesPlanifiees = (clone $query)->sum('nombre_activite_planifie');
        $activitesRealisees = (clone $query)->sum('nombre_activite_realise');
        $tauxRealisationActivites = $activitesPlanifiees > 0
            ? round(($activitesRealisees / $activitesPlanifiees) * 100, 2)
            : 0;

        $relancesPlanifiees = (clone $query)->sum('nombre_relance_planifie');
        $relancesRealisees = (clone $query)->sum('nombre_relance_realise');
        $tauxRealisationRelances = $relancesPlanifiees > 0
            ? round(($relancesRealisees / $relancesPlanifiees) * 100, 2)
            : 0;

        $propositionsEffectuees = (clone $query)->sum('nombre_proposition_effectuee');

        // 32. Raisons de perte (top 5)
        $raisonsPerte = (clone $query)->perdues()
            ->whereNotNull('raison_perte_id')
            ->where('raison_perte_id', '>', 0)
            ->with('raisonPerte:id,name')
            ->select('raison_perte_id', DB::raw('count(*) as total'))
            ->groupBy('raison_perte_id')
            ->orderByDesc('total')
            ->limit(5)
            ->get()
            ->map(function ($item) {
                return [
                    'raison_id' => $item->raison_perte_id,
                    'raison_nom' => $item->raisonPerte->name ?? 'Non définie',
                    'total' => $item->total,
                ];
            });

        // 35-37. Indicateurs Lead vs Tiers
        $totalLead = (clone $query)->whereNotNull('lead_id')->count();
        $totalTiers = (clone $query)->whereNull('lead_id')->whereNotNull('tiers_id')->count();

        $gagneesLead = (clone $query)->whereNotNull('lead_id')->where('etape_pipeline', 'GAGNE')->count();
        $gagneesTiers = (clone $query)->whereNull('lead_id')->whereNotNull('tiers_id')->where('etape_pipeline', 'GAGNE')->count();

        $tauxConversionLead = $totalLead > 0 ? round(($gagneesLead / $totalLead) * 100, 2) : 0;
        $tauxConversionTiers = $totalTiers > 0 ? round(($gagneesTiers / $totalTiers) * 100, 2) : 0;

        $budgetMoyenLead = $totalLead > 0
            ? round((clone $query)->whereNotNull('lead_id')->avg('budget_estimatif'), 2)
            : 0;
        $budgetMoyenTiers = $totalTiers > 0
            ? round((clone $query)->whereNull('lead_id')->whereNotNull('tiers_id')->avg('budget_estimatif'), 2)
            : 0;

        $budgetFinalMoyenLead = $gagneesLead > 0
            ? round((clone $query)->whereNotNull('lead_id')->where('etape_pipeline', 'GAGNE')->avg('budget_valide'), 2)
            : 0;
        $budgetFinalMoyenTiers = $gagneesTiers > 0
            ? round((clone $query)->whereNull('lead_id')->whereNotNull('tiers_id')->where('etape_pipeline', 'GAGNE')->avg('budget_valide'), 2)
            : 0;

        // Tranches de montant (budget_estimatif)
        $tranchesDef = [
            '< 10 000'          => [0,      10000],
            '10 000 - 50 000'   => [10000,  50000],
            '50 000 - 100 000'  => [50000,  100000],
            '> 100 000'         => [100000, null],
        ];
        $tranchesMontant = [];
        foreach ($tranchesDef as $label => [$min, $max]) {
            $q = clone $query;
            if ($max === null) {
                $q->where('budget_estimatif', '>=', $min);
            } else {
                $q->whereBetween('budget_estimatif', [$min, $max]);
            }
            $tranchesMontant[] = [
                'tranche' => $label,
                'total'   => $q->count(),
                'ca'      => round($q->sum('budget_estimatif'), 2),
            ];
        }

        // CA par type d'opportunité
        $typesOpp = ['Nouveau client', 'Upsell', 'Cross-sell', 'Renouvellement'];
        $caParTypeOpp = [];
        foreach ($typesOpp as $type) {
            $caParTypeOpp[] = [
                'type'      => $type,
                'total'     => (clone $query)->where('type_opportunite', $type)->count(),
                'ca_estime' => round((clone $query)->where('type_opportunite', $type)->sum('budget_estimatif'), 2),
                'ca_gagne'  => round((clone $query)->where('type_opportunite', $type)->where('etape_pipeline', 'GAGNE')->sum('budget_valide'), 2),
            ];
        }

        // CA perdu par raison de perte (avec montant)
        $caPerduParRaison = (clone $query)->perdues()
            ->whereNotNull('raison_perte_id')
            ->where('raison_perte_id', '>', 0)
            ->with('raisonPerte:id,name')
            ->select('raison_perte_id', DB::raw('count(*) as total'), DB::raw('sum(budget_estimatif) as ca_perdu'))
            ->groupBy('raison_perte_id')
            ->orderByDesc('ca_perdu')
            ->limit(5)
            ->get()
            ->map(function ($item) {
                return [
                    'raison_id'  => $item->raison_perte_id,
                    'raison_nom' => optional($item->raisonPerte)->name ?? 'Non définie',
                    'total'      => $item->total,
                    'ca_perdu'   => round($item->ca_perdu ?? 0, 2),
                ];
            });

        // Forecast par mois de clôture prévue (6 prochains mois)
        $forecastParMois = (clone $query)->actives()
            ->whereNotNull('date_cloture_prevue')
            ->where('date_cloture_prevue', '>=', Carbon::today())
            ->where('date_cloture_prevue', '<=', Carbon::today()->addMonths(6))
            ->get()
            ->groupBy(fn($opp) => Carbon::parse($opp->date_cloture_prevue)->format('Y-m'))
            ->map(function ($group, $moisKey) {
                return [
                    'mois_key'   => $moisKey,
                    'mois_label' => Carbon::parse($moisKey . '-01')->locale('fr')->isoFormat('MMM YYYY'),
                    'ca_brut'    => round($group->sum('budget_estimatif'), 2),
                    'ca_pondere' => round($group->sum('budget_pondere'), 2),
                    'nombre'     => $group->count(),
                ];
            })
            ->sortKeys()
            ->values();

        // STANDBY récupérable
        $caStandby = round((clone $query)->where('etape_pipeline', 'STANDBY')->sum('budget_estimatif'), 2);
        $nbStandby = (clone $query)->where('etape_pipeline', 'STANDBY')->count();

        return [
            // Statistiques de base (existantes)
            'total' => $total,
            'gagnees' => $gagnees,
            'perdues' => $perdues,
            'en_cours' => $enCours,
            'actives' => $actives,
            'ca_total' => round($caTotal, 2),
            'ca_pondere' => round($caPondere, 2),
            'ca_gagne' => round($caGagne, 2),
            'ca_perdu' => round($caPerdu, 2),
            'taux_conversion' => round($tauxConversion, 2),
            'taux_perte' => round($tauxPerte, 2),
            'taux_attrition' => round($tauxAttrition, 2),
            'taux_en_cours' => round($tauxEnCours, 2),

            // Nouveaux indicateurs
            'par_etape' => $parEtape,
            'budget_par_etape' => $budgetParEtape,
            'duree_moyenne_cycle' => $dureeMoyenneCycle,
            'budget_moyen' => $budgetMoyen,
            'budget_valide_moyen' => $budgetFinalMoyen,
            'ticket_moyen_gagne' => $ticketMoyenGagne,
            'ticket_moyen_perdu' => $ticketMoyenPerdu,
            'ecart_budget_moyen' => $ecartBudgetMoyen,
            'par_priorite' => $parPriorite,
            'budget_par_priorite' => $budgetParPriorite,
            'opportunites_risque' => $opportunitesRisque,
            'opportunites_urgentes' => $opportunitesUrgentes,
            'par_type' => $parType,
            'budget_par_type' => $budgetParType,
            'probabilite_moyenne' => round($probabiliteMoyenne, 2),
            'ca_haute_probabilite' => round($caHauteProbabilite, 2),
            'ca_moyenne_probabilite' => round($caMoyenneProbabilite, 2),
            'ca_faible_probabilite' => round($caFaibleProbabilite, 2),
            'activites_planifiees' => $activitesPlanifiees,
            'activites_realisees' => $activitesRealisees,
            'taux_realisation_activites' => $tauxRealisationActivites,
            'relances_planifiees' => $relancesPlanifiees,
            'relances_realisees' => $relancesRealisees,
            'taux_realisation_relances' => $tauxRealisationRelances,
            'propositions_effectuees' => $propositionsEffectuees,
            'raisons_perte' => $raisonsPerte,

            // Lead vs Tiers
            'total_lead' => $totalLead,
            'total_tiers' => $totalTiers,
            'gagnees_lead' => $gagneesLead,
            'gagnees_tiers' => $gagneesTiers,
            'taux_conversion_lead' => $tauxConversionLead,
            'taux_conversion_tiers' => $tauxConversionTiers,
            'budget_moyen_lead' => $budgetMoyenLead,
            'budget_moyen_tiers' => $budgetMoyenTiers,
            'budget_valide_moyen_lead' => $budgetFinalMoyenLead,
            'budget_valide_moyen_tiers' => $budgetFinalMoyenTiers,

            // Analyse financière & pipeline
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
        $year = now()->year;
        $lastOpportunite = Opportunite::whereYear('created_at', $year)
            ->orderByDesc('id')
            ->first();
        
        $lastNumber = 0;
        if ($lastOpportunite && $lastOpportunite->code_opportunite) {
            // Extraire le numéro du code (format: OPP-2025-00123)
            preg_match('/OPP-\d{4}-(\d+)/', $lastOpportunite->code_opportunite, $matches);
            if (isset($matches[1])) {
                $lastNumber = (int) $matches[1];
            }
        }
        
        $newNumber = str_pad($lastNumber + 1, 5, '0', STR_PAD_LEFT);
        return "OPP-{$year}-{$newNumber}";
    }
}
