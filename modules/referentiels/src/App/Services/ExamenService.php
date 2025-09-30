<?php

namespace Asnec\Referentiels\App\Services;

use Asnec\Referentiels\App\Models\Examen;
use Asnec\Referentiels\App\Models\ParametreAnalyse;
use Asnec\Referentiels\App\Models\ParametreConfiguration;
use Asnec\Referentiels\App\Models\ValeurReference;
use Asnec\Referentiels\App\Models\ValeurCritique;
use Asnec\Referentiels\App\Models\RegleInterpretation;
use Asnec\Referentiels\App\Models\ModeleCommentaire;
use Asnec\Referentiels\App\Models\ConditionPreanalytique;
use Asnec\Referentiels\App\Models\Prestation;
use Exception;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Facades\DB;

class ExamenService
{
    /**
     * Récupère tous les examens avec filtres
     */
    public function filterExamens(array $filters): Collection
    {
        $query = Examen::with([
            'prestation',
            'categorieExamen',
            'parametres',
            'conditionsPreanalytiques'
        ]);

        // Filtre par statut actif
        if (isset($filters['actif'])) {
            if ($filters['actif'] === 'true' || $filters['actif'] === true) {
                $query->actif();
            } elseif ($filters['actif'] === 'false' || $filters['actif'] === false) {
                $query->inactif();
            }
        }

        // Filtre par type d'examen
        if (!empty($filters['type_examen'])) {
            $query->byType($filters['type_examen']);
        }

        // Filtre par catégorie
        if (!empty($filters['categorie_examen_id'])) {
            $query->byCategorie($filters['categorie_examen_id']);
        }

        // Filtre par statut à jeun
        if (isset($filters['a_jeun_requis'])) {
            $query->where('a_jeun_requis', $filters['a_jeun_requis']);
        }

        // Filtre de recherche
        if (!empty($filters['search'])) {
            $query->search($filters['search']);
        }

        return $query->orderBy('libelle')->get();
    }

    /**
     * Récupère un examen par son ID avec toutes ses relations
     */
    public function getExamenById(int $id): Examen
    {
        return Examen::with([
            'prestation',
            'categorieExamen',
            'parametres.typeResultat',
            'parametres.methodeAnalyse',
            'parametres.configuration',
            'parametres.valeursReference',
            'parametres.valeursCritiques',
            'parametres.reglesInterpretation',
            'parametres.modelesCommentaires',
            'conditionsPreanalytiques',
            'modelesCommentaires',
            'reglesInterpretation',
            'createdBy',
            'updatedBy'
        ])->findOrFail($id);
    }

    /**
     * Crée un nouvel examen avec toutes ses données complexes
     */
    public function createExamen(array $data): Examen
    {
        return DB::transaction(function () use ($data) {
            \Log::info('🚀 Début création examen', ['data' => $data]);

            // 1. CRÉER LA PRESTATION EN PREMIER (OBLIGATOIRE)
            \Log::info('📝 Création prestation...');
            $prestation = $this->createPrestation($data);
            \Log::info('✅ Prestation créée', ['prestation_id' => $prestation->id]);

            // 2. CRÉER L'EXAMEN
            \Log::info('📝 Création examen...');
            $examen = $this->createExamenEntity($data['examen'], $prestation->id);
            \Log::info('✅ Examen créé', ['examen_id' => $examen->id]);

            // 3. CRÉER LES PARAMÈTRES ET LEURS RELATIONS
            if (isset($data['parametres']) && is_array($data['parametres'])) {
                foreach ($data['parametres'] as $parametreData) {
                    $this->createParametreComplet($examen, $parametreData);
                }
            }

            // 4. CRÉER LES CONDITIONS PRÉANALYTIQUES
            \Log::info('📝 Création conditions préanalytiques...');
            if (isset($data['conditions_preanalytiques']) && is_array($data['conditions_preanalytiques'])) {
                \Log::info('📋 Données conditions préanalytiques', ['conditions' => $data['conditions_preanalytiques']]);
                foreach ($data['conditions_preanalytiques'] as $conditionData) {
                    $condition = $this->createConditionPreanalytique($examen->id, $conditionData);
                    \Log::info('✅ Condition préanalytique créée', ['condition_id' => $condition->id]);
                }
            } else {
                \Log::warning('⚠️ Aucune condition préanalytique fournie');
            }

            return $this->getExamenById($examen->id);
        });
    }

    /**
     * Crée la prestation avant l'examen
     */
    private function createPrestation(array $data): Prestation
    {
        \Log::info('📋 Données reçues pour prestation', ['prestation_data' => $data['prestation'] ?? 'non fournie']);

        $prestationData = [
            'categories_bien_service_id' => $data['prestation']['categorie_bien_service_id'] ?? null,
            'name' => $data['examen']['libelle'] ?? 'Prestation Examen',
            'type' => $data['prestation']['type'] ?? 'EXAMEN',
            'tag' => $data['prestation']['tag'] ?? $data['examen']['code'] ?? 'EXAMEN',
            'prix' => $data['prestation']['prix'] ?? null,
            'is_active' => $data['prestation']['actif'] ?? true
        ];

        \Log::info('📦 Données prestation finales', ['prestationData' => $prestationData]);

        try {
            \Log::info('🔄 Tentative de création prestation...');
            $prestation = Prestation::create($prestationData);
            \Log::info('✅ Prestation sauvegardée', ['prestation' => $prestation->toArray()]);
            return $prestation;
        } catch (\Exception $e) {
            \Log::error('❌ Erreur lors de la création prestation', [
                'error' => $e->getMessage(),
                'trace' => $e->getTraceAsString(),
                'data' => $prestationData
            ]);
            throw $e;
        }
    }

    /**
     * Crée l'entité examen
     */
    private function createExamenEntity(array $examenData, int $prestationId): Examen
    {
        $examenData['prestation_id'] = $prestationId;

        // Valeurs par défaut
        $examenData['delai_rendu_heures'] = $examenData['delai_rendu_heures'] ?? 24;
        $examenData['a_jeun_requis'] = $examenData['a_jeun_requis'] ?? false;
        $examenData['necessite_validation_biologiste'] = $examenData['necessite_validation_biologiste'] ?? true;
        $examenData['actif'] = $examenData['actif'] ?? true;

        return Examen::create($examenData);
    }

    /**
     * Crée un paramètre complet avec toutes ses relations
     */
    private function createParametreComplet(Examen $examen, array $parametreData): ParametreAnalyse
    {
        // 1. Créer le paramètre d'analyse
        $parametre = ParametreAnalyse::create($parametreData['parametre']);

        // 2. Créer la configuration
        if (isset($parametreData['configuration'])) {
            $configData = $parametreData['configuration'];
            $configData['parametre_analyse_id'] = $parametre->id;

            // VALIDATION CRITIQUE : format_saisie doit être input_number pour NUMERIQUE
            if ($parametre->type_resultat_id == 1 && $configData['format_saisie'] !== 'input_number') {
                throw new Exception('Le format de saisie doit être "input_number" pour un type de résultat numérique');
            }

            ParametreConfiguration::create($configData);
        }

        // 3. Créer la liaison examen-paramètre
        if (isset($parametreData['liaison_examen'])) {
            $liaisonData = $parametreData['liaison_examen'];

            // VALIDATION CRITIQUE : groupe_id doit être NULL pour type Simple
            if ($examen->type_examen === 'Simple' && isset($liaisonData['groupe_id']) && $liaisonData['groupe_id'] !== null) {
                throw new Exception('Le groupe_id doit être NULL pour un examen de type Simple');
            }

            $liaisonData['groupe_id'] = $liaisonData['groupe_id'] ?? null;
            $liaisonData['ordre_affichage'] = $liaisonData['ordre_affichage'] ?? 1;
            $liaisonData['obligatoire'] = $liaisonData['obligatoire'] ?? true;
            $liaisonData['afficher_dans_rapport'] = $liaisonData['afficher_dans_rapport'] ?? true;
            $liaisonData['largeur_colonne'] = $liaisonData['largeur_colonne'] ?? 100;

            $examen->parametres()->attach($parametre->id, $liaisonData);
        }

        // 4. Créer les valeurs de référence (AU MOINS 1 OBLIGATOIRE)
        if (isset($parametreData['valeurs_reference']) && is_array($parametreData['valeurs_reference'])) {
            foreach ($parametreData['valeurs_reference'] as $valeurRefData) {
                $valeurRefData['parametre_analyse_id'] = $parametre->id;
                $valeurRefData['actif'] = $valeurRefData['actif'] ?? true;
                ValeurReference::create($valeurRefData);
            }
        } else {
            throw new Exception('Au moins une valeur de référence est obligatoire pour chaque paramètre');
        }

        // 5. Créer les valeurs critiques (optionnel)
        if (isset($parametreData['valeurs_critiques']) && is_array($parametreData['valeurs_critiques'])) {
            foreach ($parametreData['valeurs_critiques'] as $valeurCritData) {
                $valeurCritData['parametre_analyse_id'] = $parametre->id;
                ValeurCritique::create($valeurCritData);
            }
        }

        // 6. Créer les règles d'interprétation (optionnel)
        if (isset($parametreData['regles_interpretation']) && is_array($parametreData['regles_interpretation'])) {
            foreach ($parametreData['regles_interpretation'] as $regleData) {
                $regleData['parametre_analyse_id'] = $parametre->id;
                $regleData['examen_id'] = $examen->id;
                $regleData['actif'] = $regleData['actif'] ?? true;
                RegleInterpretation::create($regleData);
            }
        }

        // 7. Créer les modèles de commentaires (optionnel)
        \Log::info('📝 Création modèles de commentaires...');
        if (isset($parametreData['modeles_commentaires']) && is_array($parametreData['modeles_commentaires'])) {
            \Log::info('📋 Données modèles commentaires', ['modeles' => $parametreData['modeles_commentaires']]);
            foreach ($parametreData['modeles_commentaires'] as $modeleData) {
                $modeleData['parametre_analyse_id'] = $parametre->id;
                $modeleData['examen_id'] = $examen->id;
                $modeleData['actif'] = $modeleData['actif'] ?? true;
                $modeleData['utilisation_count'] = 0;

                \Log::info('📦 Données modèle commentaire à créer', ['modeleData' => $modeleData]);
                $modele = ModeleCommentaire::create($modeleData);
                \Log::info('✅ Modèle commentaire créé', ['modele_id' => $modele->id]);
            }
        } else {
            \Log::warning('⚠️ Aucun modèle de commentaire fourni pour ce paramètre');
        }

        return $parametre;
    }

    /**
     * Crée une condition préanalytique
     */
    private function createConditionPreanalytique(int $examenId, array $conditionData): ConditionPreanalytique
    {
        $conditionData['examen_id'] = $examenId;
        $conditionData['obligatoire'] = $conditionData['obligatoire'] ?? false;

        return ConditionPreanalytique::create($conditionData);
    }

    /**
     * Met à jour un examen existant
     */
    public function updateExamen(array $data, int $id): Examen
    {
        return DB::transaction(function () use ($data, $id) {
            $examen = Examen::findOrFail($id);

            // Mettre à jour l'examen
            if (isset($data['examen'])) {
                $examen->update($data['examen']);
            }

            // Mettre à jour la prestation associée
            if ($examen->prestation) {
                $prestationData = [
                    'actif' => $data['examen']['actif'] ?? $examen->actif
                ];
                if (isset($data['prestation']['categorie_bien_service_id'])) {
                    $prestationData['categorie_bien_service_id'] = $data['prestation']['categorie_bien_service_id'];
                }
                $examen->prestation->update($prestationData);
            }

            // Gérer les suppressions demandées
            $this->handleDeletions($data);

            // Mettre à jour ou créer les paramètres
            if (isset($data['parametres']) && is_array($data['parametres'])) {
                foreach ($data['parametres'] as $parametreData) {
                    if (isset($parametreData['id'])) {
                        $this->updateParametreComplet($examen, $parametreData);
                    } else {
                        $this->createParametreComplet($examen, $parametreData);
                    }
                }
            }

            // Mettre à jour les conditions préanalytiques
            if (isset($data['conditions_preanalytiques']) && is_array($data['conditions_preanalytiques'])) {
                foreach ($data['conditions_preanalytiques'] as $conditionData) {
                    if (isset($conditionData['id'])) {
                        $condition = ConditionPreanalytique::find($conditionData['id']);
                        if ($condition) {
                            $condition->update($conditionData);
                        }
                    } else {
                        $this->createConditionPreanalytique($examen->id, $conditionData);
                    }
                }
            }

            return $this->getExamenById($examen->id);
        });
    }

    /**
     * Gère les suppressions lors de la mise à jour
     */
    private function handleDeletions(array $data): void
    {
        if (isset($data['parametres_to_delete'])) {
            ParametreAnalyse::whereIn('id', $data['parametres_to_delete'])->delete();
        }

        if (isset($data['valeurs_reference_to_delete'])) {
            ValeurReference::whereIn('id', $data['valeurs_reference_to_delete'])->delete();
        }

        if (isset($data['valeurs_critiques_to_delete'])) {
            ValeurCritique::whereIn('id', $data['valeurs_critiques_to_delete'])->delete();
        }

        if (isset($data['regles_interpretation_to_delete'])) {
            RegleInterpretation::whereIn('id', $data['regles_interpretation_to_delete'])->delete();
        }

        if (isset($data['modeles_commentaires_to_delete'])) {
            ModeleCommentaire::whereIn('id', $data['modeles_commentaires_to_delete'])->delete();
        }

        if (isset($data['conditions_preanalytiques_to_delete'])) {
            ConditionPreanalytique::whereIn('id', $data['conditions_preanalytiques_to_delete'])->delete();
        }
    }

    /**
     * Met à jour un paramètre complet existant
     */
    private function updateParametreComplet(Examen $examen, array $parametreData): ParametreAnalyse
    {
        $parametre = ParametreAnalyse::findOrFail($parametreData['id']);

        // Mettre à jour le paramètre
        if (isset($parametreData['parametre'])) {
            $parametre->update($parametreData['parametre']);
        }

        // Mettre à jour la configuration
        if (isset($parametreData['configuration'])) {
            $configuration = $parametre->configuration;
            if ($configuration) {
                $configuration->update($parametreData['configuration']);
            } else {
                $configData = $parametreData['configuration'];
                $configData['parametre_analyse_id'] = $parametre->id;
                ParametreConfiguration::create($configData);
            }
        }

        // Mettre à jour la liaison examen-paramètre
        if (isset($parametreData['liaison_examen'])) {
            $examen->parametres()->updateExistingPivot($parametre->id, $parametreData['liaison_examen']);
        }

        // Mettre à jour ou créer les valeurs de référence
        if (isset($parametreData['valeurs_reference'])) {
            foreach ($parametreData['valeurs_reference'] as $valeurRefData) {
                if (isset($valeurRefData['id'])) {
                    $valeurRef = ValeurReference::find($valeurRefData['id']);
                    if ($valeurRef) {
                        $valeurRef->update($valeurRefData);
                    }
                } else {
                    $valeurRefData['parametre_analyse_id'] = $parametre->id;
                    ValeurReference::create($valeurRefData);
                }
            }
        }

        // Continuer pour les autres relations...

        return $parametre;
    }

    /**
     * Supprime un examen
     */
    public function deleteExamen(int $id): bool
    {
        return DB::transaction(function () use ($id) {
            $examen = Examen::findOrFail($id);

            // Supprimer l'examen (cascade géré par les foreign keys)
            $result = $examen->delete();

            // Supprimer la prestation associée
            if ($examen->prestation) {
                $examen->prestation->delete();
            }

            return $result;
        });
    }

    /**
     * Récupère les examens actifs
     */
    public function getActiveExamens(): Collection
    {
        return Examen::actif()
            ->with(['prestation', 'categorieExamen'])
            ->orderBy('libelle')
            ->get();
    }

    /**
     * Recherche des examens
     */
    public function searchExamens(array $criteria): Collection
    {
        $query = Examen::with(['prestation', 'categorieExamen']);

        foreach ($criteria as $field => $value) {
            if (!empty($value)) {
                $query->where($field, 'like', "%{$value}%");
            }
        }

        return $query->orderBy('libelle')->get();
    }

    /**
     * Récupère les statistiques
     */
    public function getStatistics(): array
    {
        return [
            'total' => Examen::count(),
            'actifs' => Examen::actif()->count(),
            'inactifs' => Examen::inactif()->count(),
            'par_type' => Examen::select('type_examen', DB::raw('count(*) as total'))
                ->groupBy('type_examen')
                ->get()
                ->pluck('total', 'type_examen'),
            'pourcentage_actifs' => Examen::count() > 0
                ? round((Examen::actif()->count() / Examen::count()) * 100, 2)
                : 0
        ];
    }

    /**
     * Change le statut d'un examen
     */
    public function toggleStatus(int $id): Examen
    {
        return DB::transaction(function () use ($id) {
            $examen = Examen::findOrFail($id);
            $examen->actif = !$examen->actif;
            $examen->save();

            // Synchroniser avec la prestation
            if ($examen->prestation) {
                $examen->prestation->actif = $examen->actif;
                $examen->prestation->save();
            }

            return $examen;
        });
    }

    /**
     * Récupère les examens par catégorie
     */
    public function getExamensByCategorie(int $categorieId): Collection
    {
        return Examen::byCategorie($categorieId)
            ->actif()
            ->with(['prestation'])
            ->orderBy('libelle')
            ->get();
    }

    /**
     * Vérifie si un code examen existe
     */
    public function codeExamenExists(string $code, ?int $excludeId = null): bool
    {
        $query = Examen::where('code', strtoupper($code));

        if ($excludeId) {
            $query->where('id', '!=', $excludeId);
        }

        return $query->exists();
    }

    /**
     * Duplique un examen
     */
    public function duplicateExamen(int $id): Examen
    {
        return DB::transaction(function () use ($id) {
            $original = $this->getExamenById($id);

            // Créer un nouveau code unique
            $newCode = $this->generateUniqueCode($original->code);

            $newData = [
                'examen' => array_merge($original->toArray(), [
                    'code' => $newCode,
                    'libelle' => $original->libelle . ' (Copie)',
                    'actif' => false // Nouvelle copie inactive par défaut
                ]),
                'parametres' => [],
                'conditions_preanalytiques' => []
            ];

            // Dupliquer les paramètres et leurs relations
            foreach ($original->parametres as $parametre) {
                $parametreData = [
                    'parametre' => $parametre->toArray(),
                    'configuration' => $parametre->configuration ? $parametre->configuration->toArray() : null,
                    'liaison_examen' => $parametre->pivot->toArray(),
                    'valeurs_reference' => $parametre->valeursReference->toArray(),
                    'valeurs_critiques' => $parametre->valeursCritiques->toArray(),
                    'regles_interpretation' => $parametre->reglesInterpretation->toArray(),
                    'modeles_commentaires' => $parametre->modelesCommentaires->toArray()
                ];

                $newData['parametres'][] = $parametreData;
            }

            // Dupliquer les conditions préanalytiques
            foreach ($original->conditionsPreanalytiques as $condition) {
                $newData['conditions_preanalytiques'][] = $condition->toArray();
            }

            return $this->createExamen($newData);
        });
    }

    /**
     * Génère un code unique basé sur un code existant
     */
    private function generateUniqueCode(string $baseCode): string
    {
        $counter = 1;
        $newCode = $baseCode . '_' . $counter;

        while ($this->codeExamenExists($newCode)) {
            $counter++;
            $newCode = $baseCode . '_' . $counter;
        }

        return $newCode;
    }

    /**
     * Valide un examen pour la mise en production
     */
    public function validateExamenForProduction(int $id): array
    {
        $examen = $this->getExamenById($id);
        $errors = [];
        $warnings = [];

        // Validation de base
        if (!$examen->actif) {
            $errors[] = 'L\'examen doit être actif pour être mis en production';
        }

        if ($examen->parametres->isEmpty()) {
            $errors[] = 'L\'examen doit avoir au moins un paramètre';
        }

        // Validation des paramètres
        foreach ($examen->parametres as $parametre) {
            if (!$parametre->actif) {
                $warnings[] = "Le paramètre {$parametre->libelle} est inactif";
            }

            if (!$parametre->configuration) {
                $errors[] = "Le paramètre {$parametre->libelle} n'a pas de configuration";
            }

            if ($parametre->valeursReference->isEmpty()) {
                $errors[] = "Le paramètre {$parametre->libelle} n'a pas de valeurs de référence";
            }
        }

        // Validation des conditions préanalytiques obligatoires
        $conditionsObligatoires = $examen->conditionsPreanalytiques->where('obligatoire', true);
        if ($conditionsObligatoires->isEmpty() && $examen->a_jeun_requis) {
            $warnings[] = 'Aucune condition préanalytique obligatoire définie alors que l\'examen requiert le jeûne';
        }

        return [
            'valid' => empty($errors),
            'errors' => $errors,
            'warnings' => $warnings,
            'ready_for_production' => empty($errors) && count($warnings) <= 2
        ];
    }

    /**
     * Récupère les paramètres d'un examen
     */
    public function getExamenParametres(int $examenId): Collection
    {
        $examen = Examen::findOrFail($examenId);
        return $examen->parametres()->with([
            'typeResultat',
            'methodeAnalyse',
            'configuration',
            'valeursReference',
            'valeursCritiques',
            'reglesInterpretation',
            'modelesCommentaires'
        ])->get();
    }

    /**
     * Met à jour les paramètres d'un examen
     */
    public function updateExamenParametres(int $examenId, array $parametres): Examen
    {
        return DB::transaction(function () use ($examenId, $parametres) {
            $examen = Examen::findOrFail($examenId);

            // Supprimer les anciennes liaisons
            $examen->parametres()->detach();

            // Créer les nouvelles liaisons
            foreach ($parametres as $parametreData) {
                $examen->parametres()->attach(
                    $parametreData['parametre_id'],
                    [
                        'groupe_id' => $parametreData['groupe_id'] ?? null,
                        'ordre_affichage' => $parametreData['ordre_affichage'] ?? 1,
                        'obligatoire' => $parametreData['obligatoire'] ?? true,
                        'afficher_dans_rapport' => $parametreData['afficher_dans_rapport'] ?? true,
                        'largeur_colonne' => $parametreData['largeur_colonne'] ?? 100
                    ]
                );
            }

            return $this->getExamenById($examenId);
        });
    }

    /**
     * Récupère les conditions préanalytiques d'un examen
     */
    public function getConditionsPreanalytiques(int $examenId): Collection
    {
        return ConditionPreanalytique::where('examen_id', $examenId)
            ->orderBy('obligatoire', 'desc')
            ->orderBy('type_condition')
            ->get();
    }
}