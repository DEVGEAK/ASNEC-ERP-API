<?php

namespace Asnec\Referentiels\App\Services;

use Asnec\Referentiels\App\Models\Examen;
use Asnec\Referentiels\App\Models\ParametreAnalyse;
use Asnec\Referentiels\App\Models\ParametreConfiguration;
use Asnec\Referentiels\App\Models\ModeleCommentaire;
use Asnec\Referentiels\App\Models\ConditionPreanalytique;
use Asnec\Referentiels\App\Models\Prestation;
use Asnec\Referentiels\App\Models\ProtocoleExamen;
use Asnec\Referentiels\App\Models\TableauInterpretation;
use Asnec\Referentiels\App\Models\ProfilGraphique;
use Exception;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Facades\DB;

class ExamenTexteLibreService
{
    /**
     * Récupère tous les examens TEXTE_LIBRE avec filtres
     */
    public function filterExamensTexteLibre(array $filters): Collection
    {
        $query = Examen::with([
            'prestation',
            'categorieExamen',
            'parametres.typeResultat',
            'parametres.methodeAnalyse',
            'parametres.configuration',
            'parametres.modelesCommentaires',
            'conditionsPreanalytiques',
            'protocolesExamens'
        ])->whereHas('parametres.typeResultat', function ($q) {
            $q->where('libelle', 'TEXTE_LIBRE');
        });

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
     * Récupère un examen TEXTE_LIBRE par son ID avec toutes ses relations
     */
    public function getExamenTexteLibreById(int $id): Examen
    {
        return Examen::with([
            'prestation',
            'categorieExamen',
            'parametres.typeResultat',
            'parametres.methodeAnalyse',
            'parametres.configuration',
            'parametres.modelesCommentaires',
            'conditionsPreanalytiques',
            'protocolesExamens',
            'modelesCommentaires',
            'createdBy',
            'updatedBy'
        ])->findOrFail($id);
    }

    /**
     * Crée un nouvel examen TEXTE_LIBRE avec toutes ses données complexes
     */
    public function createExamenTexteLibre(array $data): Examen
    {
        return DB::transaction(function () use ($data) {
            \Log::info('🚀 Début création examen TEXTE_LIBRE', ['data' => $data]);

            // 1. CRÉER LA PRESTATION EN PREMIER (OBLIGATOIRE)
            \Log::info('📝 Création prestation...');
            $prestation = $this->createPrestation($data);
            \Log::info('✅ Prestation créée', ['prestation_id' => $prestation->id]);

            // 2. CRÉER L'EXAMEN
            \Log::info('📝 Création examen...');
            $examen = $this->createExamenEntity($data['examen'], $prestation->id);
            \Log::info('✅ Examen créé', ['examen_id' => $examen->id]);

            // 3. CRÉER LES PARAMÈTRES TEXTE_LIBRE ET LEURS RELATIONS
            if (isset($data['parametres']) && is_array($data['parametres'])) {
                foreach ($data['parametres'] as $parametreData) {
                    $this->createParametreTexteLibre($examen, $parametreData);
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

            // 5. CRÉER LES PROTOCOLES D'EXAMENS (spécifique à TEXTE_LIBRE)
            \Log::info('📝 Création protocoles examens...');
            if (isset($data['protocoles_examens']) && is_array($data['protocoles_examens'])) {
                \Log::info('📋 Données protocoles examens', ['protocoles' => $data['protocoles_examens']]);
                foreach ($data['protocoles_examens'] as $protocoleData) {
                    $protocole = $this->createProtocoleExamen($examen->id, $protocoleData);
                    \Log::info('✅ Protocole examen créé', ['protocole_id' => $protocole->id]);
                }
            } else {
                \Log::warning('⚠️ Aucun protocole d\'examen fourni');
            }

            // 6. CRÉER LES TABLEAUX D'INTERPRÉTATION (pour β-HCG TEXTE_LIBRE)
            \Log::info('📝 Création tableaux d\'interprétation...');
            if (isset($data['tableaux_interpretation']) && is_array($data['tableaux_interpretation'])) {
                \Log::info('📋 Données tableaux interprétation', ['tableaux' => $data['tableaux_interpretation']]);
                foreach ($data['tableaux_interpretation'] as $tableauData) {
                    // Créer le tableau d'interprétation lié aux paramètres
                    foreach ($examen->parametres as $parametre) {
                        $tableauData['parametre_id'] = $parametre->id;
                        $tableau = TableauInterpretation::create($tableauData);
                        \Log::info('✅ Tableau d\'interprétation créé', ['tableau_id' => $tableau->id]);
                        break; // Un tableau par examen pour l'instant
                    }
                }
            } else {
                \Log::warning('⚠️ Aucun tableau d\'interprétation fourni');
            }

            // 7. CRÉER LES PROFILS GRAPHIQUES (pour électrophorèse TEXTE_LIBRE)
            \Log::info('📝 Création profils graphiques...');
            if (isset($data['profils_graphiques']) && is_array($data['profils_graphiques'])) {
                \Log::info('📋 Données profils graphiques', ['profils' => $data['profils_graphiques']]);
                foreach ($data['profils_graphiques'] as $profilData) {
                    // Les profils graphiques seront créés lors de la saisie des résultats
                    // On stocke juste les templates ici
                    $profilData['examen_prescrit_id'] = $examen->id; // Référence temporaire
                    $profil = ProfilGraphique::create($profilData);
                    \Log::info('✅ Profil graphique créé', ['profil_id' => $profil->id]);
                }
            } else {
                \Log::warning('⚠️ Aucun profil graphique fourni');
            }

            return $this->getExamenTexteLibreById($examen->id);
        });
    }

    /**
     * Crée la prestation avant l'examen (identique à ExamenService)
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
     * Crée l'entité examen (identique à ExamenService)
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
     * Crée un paramètre TEXTE_LIBRE avec ses relations spécifiques
     */
    private function createParametreTexteLibre(Examen $examen, array $parametreData): ParametreAnalyse
    {
        \Log::info('📝 Création paramètre TEXTE_LIBRE', ['parametre_data' => $parametreData]);

        // 1. VALIDATION : Le type_resultat_id doit correspondre à TEXTE_LIBRE
        $typeResultatId = $parametreData['parametre']['type_resultat_id'];
        if (!$this->isTexteLibreTypeResultat($typeResultatId)) {
            throw new Exception('Le type de résultat doit être TEXTE_LIBRE pour ce type d\'examen');
        }

        // 2. Créer le paramètre d'analyse
        $parametre = ParametreAnalyse::create($parametreData['parametre']);
        \Log::info('✅ Paramètre créé', ['parametre_id' => $parametre->id]);

        // 3. Créer la configuration avec validation TEXTE_LIBRE
        if (isset($parametreData['configuration'])) {
            $configData = $parametreData['configuration'];
            $configData['parametre_analyse_id'] = $parametre->id;

            // VALIDATION CRITIQUE : format_saisie doit être textarea ou input_text pour TEXTE_LIBRE
            $formatsSaisieAutorises = ['textarea', 'input_text'];
            if (!in_array($configData['format_saisie'], $formatsSaisieAutorises)) {
                throw new Exception('Le format de saisie doit être "textarea" ou "input_text" pour un type de résultat TEXTE_LIBRE');
            }

            ParametreConfiguration::create($configData);
            \Log::info('✅ Configuration créée', ['format_saisie' => $configData['format_saisie']]);
        }

        // 4. Créer la liaison examen-paramètre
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
            \Log::info('✅ Liaison examen-paramètre créée');
        }

        // 5. CRÉER LES MODÈLES DE COMMENTAIRES (spécifique TEXTE_LIBRE)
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

        // NOTE : Pour TEXTE_LIBRE, on ne crée PAS :
        // - valeurs_reference (non applicable)
        // - valeurs_critiques (non applicable)
        // - regles_interpretation (non applicable)

        return $parametre;
    }

    /**
     * Vérifie si un type_resultat_id correspond à TEXTE_LIBRE
     */
    private function isTexteLibreTypeResultat(int $typeResultatId): bool
    {
        // Récupérer le type de résultat depuis la base de données
        $typeResultat = \DB::table('types_resultats')->where('id', $typeResultatId)->first();
        return $typeResultat && strtoupper($typeResultat->libelle) === 'TEXTE_LIBRE';
    }

    /**
     * Crée une condition préanalytique (identique à ExamenService)
     */
    private function createConditionPreanalytique(int $examenId, array $conditionData): ConditionPreanalytique
    {
        $conditionData['examen_id'] = $examenId;
        $conditionData['obligatoire'] = $conditionData['obligatoire'] ?? false;

        return ConditionPreanalytique::create($conditionData);
    }

    /**
     * Crée un protocole d'examen (spécifique à TEXTE_LIBRE)
     */
    private function createProtocoleExamen(int $examenId, array $protocoleData): ProtocoleExamen
    {
        $protocoleData['examen_id'] = $examenId;
        $protocoleData['actif'] = $protocoleData['actif'] ?? true;
        $protocoleData['ordre_execution'] = $protocoleData['ordre_execution'] ?? 1;

        return ProtocoleExamen::create($protocoleData);
    }

    /**
     * Met à jour un examen TEXTE_LIBRE existant
     */
    public function updateExamenTexteLibre(array $data, int $id): Examen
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

            // Mettre à jour ou créer les paramètres TEXTE_LIBRE
            if (isset($data['parametres']) && is_array($data['parametres'])) {
                foreach ($data['parametres'] as $parametreData) {
                    if (isset($parametreData['id'])) {
                        $this->updateParametreTexteLibre($examen, $parametreData);
                    } else {
                        $this->createParametreTexteLibre($examen, $parametreData);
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

            // Mettre à jour les protocoles d'examens
            if (isset($data['protocoles_examens']) && is_array($data['protocoles_examens'])) {
                foreach ($data['protocoles_examens'] as $protocoleData) {
                    if (isset($protocoleData['id'])) {
                        $protocole = ProtocoleExamen::find($protocoleData['id']);
                        if ($protocole) {
                            $protocole->update($protocoleData);
                        }
                    } else {
                        $this->createProtocoleExamen($examen->id, $protocoleData);
                    }
                }
            }

            // Mettre à jour les tableaux d'interprétation
            if (isset($data['tableaux_interpretation']) && is_array($data['tableaux_interpretation'])) {
                foreach ($data['tableaux_interpretation'] as $tableauData) {
                    if (isset($tableauData['id'])) {
                        $tableau = TableauInterpretation::find($tableauData['id']);
                        if ($tableau) {
                            $tableau->update($tableauData);
                        }
                    } else {
                        // Créer nouveau tableau lié aux paramètres
                        foreach ($examen->parametres as $parametre) {
                            $tableauData['parametre_id'] = $parametre->id;
                            TableauInterpretation::create($tableauData);
                            break;
                        }
                    }
                }
            }

            // Mettre à jour les profils graphiques
            if (isset($data['profils_graphiques']) && is_array($data['profils_graphiques'])) {
                foreach ($data['profils_graphiques'] as $profilData) {
                    if (isset($profilData['id'])) {
                        $profil = ProfilGraphique::find($profilData['id']);
                        if ($profil) {
                            $profil->update($profilData);
                        }
                    } else {
                        $profilData['examen_prescrit_id'] = $examen->id;
                        ProfilGraphique::create($profilData);
                    }
                }
            }

            return $this->getExamenTexteLibreById($examen->id);
        });
    }

    /**
     * Gère les suppressions lors de la mise à jour (adapté pour TEXTE_LIBRE)
     */
    private function handleDeletions(array $data): void
    {
        if (isset($data['parametres_to_delete'])) {
            ParametreAnalyse::whereIn('id', $data['parametres_to_delete'])->delete();
        }

        if (isset($data['modeles_commentaires_to_delete'])) {
            ModeleCommentaire::whereIn('id', $data['modeles_commentaires_to_delete'])->delete();
        }

        if (isset($data['conditions_preanalytiques_to_delete'])) {
            ConditionPreanalytique::whereIn('id', $data['conditions_preanalytiques_to_delete'])->delete();
        }

        if (isset($data['protocoles_examens_to_delete'])) {
            ProtocoleExamen::whereIn('id', $data['protocoles_examens_to_delete'])->delete();
        }

        if (isset($data['tableaux_interpretation_to_delete'])) {
            TableauInterpretation::whereIn('id', $data['tableaux_interpretation_to_delete'])->delete();
        }

        if (isset($data['profils_graphiques_to_delete'])) {
            ProfilGraphique::whereIn('id', $data['profils_graphiques_to_delete'])->delete();
        }
    }

    /**
     * Met à jour un paramètre TEXTE_LIBRE existant
     */
    private function updateParametreTexteLibre(Examen $examen, array $parametreData): ParametreAnalyse
    {
        $parametre = ParametreAnalyse::findOrFail($parametreData['id']);

        // Mettre à jour le paramètre
        if (isset($parametreData['parametre'])) {
            $parametre->update($parametreData['parametre']);
        }

        // Mettre à jour la configuration avec validation TEXTE_LIBRE
        if (isset($parametreData['configuration'])) {
            $configuration = $parametre->configuration;

            // Valider le format de saisie
            $formatsSaisieAutorises = ['textarea', 'input_text'];
            if (isset($parametreData['configuration']['format_saisie']) &&
                !in_array($parametreData['configuration']['format_saisie'], $formatsSaisieAutorises)) {
                throw new Exception('Le format de saisie doit être "textarea" ou "input_text" pour un type de résultat TEXTE_LIBRE');
            }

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

        // Mettre à jour ou créer les modèles de commentaires
        if (isset($parametreData['modeles_commentaires'])) {
            foreach ($parametreData['modeles_commentaires'] as $modeleData) {
                if (isset($modeleData['id'])) {
                    $modele = ModeleCommentaire::find($modeleData['id']);
                    if ($modele) {
                        $modele->update($modeleData);
                    }
                } else {
                    $modeleData['parametre_analyse_id'] = $parametre->id;
                    $modeleData['examen_id'] = $examen->id;
                    ModeleCommentaire::create($modeleData);
                }
            }
        }

        return $parametre;
    }

    /**
     * Valide un examen TEXTE_LIBRE pour la mise en production
     */
    public function validateExamenTexteLibreForProduction(int $id): array
    {
        $examen = $this->getExamenTexteLibreById($id);
        $errors = [];
        $warnings = [];

        // Validation de base
        if (!$examen->actif) {
            $errors[] = 'L\'examen doit être actif pour être mis en production';
        }

        if ($examen->parametres->isEmpty()) {
            $errors[] = 'L\'examen doit avoir au moins un paramètre';
        }

        // Validation des paramètres TEXTE_LIBRE
        foreach ($examen->parametres as $parametre) {
            if (!$parametre->actif) {
                $warnings[] = "Le paramètre {$parametre->libelle} est inactif";
            }

            if (!$parametre->configuration) {
                $errors[] = "Le paramètre {$parametre->libelle} n'a pas de configuration";
            } else {
                // Vérifier le format de saisie
                $formatsSaisieAutorises = ['textarea', 'input_text'];
                if (!in_array($parametre->configuration->format_saisie, $formatsSaisieAutorises)) {
                    $errors[] = "Le paramètre {$parametre->libelle} a un format de saisie invalide pour TEXTE_LIBRE";
                }
            }

            // Pour TEXTE_LIBRE, les modèles de commentaires sont recommandés
            if ($parametre->modelesCommentaires->isEmpty()) {
                $warnings[] = "Le paramètre {$parametre->libelle} n'a pas de modèles de commentaires (recommandé pour TEXTE_LIBRE)";
            }
        }

        // Validation des protocoles d'examens (recommandé pour TEXTE_LIBRE)
        if ($examen->protocolesExamens->isEmpty()) {
            $warnings[] = 'Aucun protocole d\'examen défini (recommandé pour TEXTE_LIBRE)';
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
            'ready_for_production' => empty($errors) && count($warnings) <= 3
        ];
    }

    /**
     * Récupère les examens TEXTE_LIBRE actifs
     */
    public function getActiveExamensTexteLibre(): Collection
    {
        return Examen::actif()
            ->whereHas('parametres.typeResultat', function ($q) {
                $q->where('libelle', 'TEXTE_LIBRE');
            })
            ->with(['prestation', 'categorieExamen'])
            ->orderBy('libelle')
            ->get();
    }

    /**
     * Récupère les statistiques spécifiques aux examens TEXTE_LIBRE
     */
    public function getStatisticsTexteLibre(): array
    {
        $baseQuery = Examen::whereHas('parametres.typeResultat', function ($q) {
            $q->where('libelle', 'TEXTE_LIBRE');
        });

        return [
            'total_texte_libre' => $baseQuery->count(),
            'actifs_texte_libre' => (clone $baseQuery)->actif()->count(),
            'inactifs_texte_libre' => (clone $baseQuery)->inactif()->count(),
            'avec_protocoles' => (clone $baseQuery)->has('protocolesExamens')->count(),
            'sans_protocoles' => (clone $baseQuery)->doesntHave('protocolesExamens')->count(),
            'pourcentage_actifs_texte_libre' => $baseQuery->count() > 0
                ? round(((clone $baseQuery)->actif()->count() / $baseQuery->count()) * 100, 2)
                : 0
        ];
    }

    /**
     * Supprime un examen TEXTE_LIBRE
     */
    public function deleteExamenTexteLibre(int $id): bool
    {
        return DB::transaction(function () use ($id) {
            $examen = Examen::findOrFail($id);

            // Vérifier que c'est bien un examen TEXTE_LIBRE
            $isTexteLibre = $examen->parametres()
                ->whereHas('typeResultat', function ($q) {
                    $q->where('libelle', 'TEXTE_LIBRE');
                })
                ->exists();

            if (!$isTexteLibre) {
                throw new Exception('Cet examen n\'est pas de type TEXTE_LIBRE');
            }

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
     * Recherche des examens TEXTE_LIBRE
     */
    public function searchExamensTexteLibre(array $criteria): Collection
    {
        $query = Examen::with(['prestation', 'categorieExamen'])
            ->whereHas('parametres.typeResultat', function ($q) {
                $q->where('libelle', 'TEXTE_LIBRE');
            });

        foreach ($criteria as $field => $value) {
            if (!empty($value)) {
                $query->where($field, 'like', "%{$value}%");
            }
        }

        return $query->orderBy('libelle')->get();
    }

    /**
     * Change le statut d'un examen TEXTE_LIBRE
     */
    public function toggleStatusTexteLibre(int $id): Examen
    {
        return DB::transaction(function () use ($id) {
            $examen = Examen::findOrFail($id);

            // Vérifier que c'est bien un examen TEXTE_LIBRE
            $isTexteLibre = $examen->parametres()
                ->whereHas('typeResultat', function ($q) {
                    $q->where('libelle', 'TEXTE_LIBRE');
                })
                ->exists();

            if (!$isTexteLibre) {
                throw new Exception('Cet examen n\'est pas de type TEXTE_LIBRE');
            }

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
     * Récupère les examens TEXTE_LIBRE par catégorie
     */
    public function getExamensTexteLibreByCategorie(int $categorieId): Collection
    {
        return Examen::byCategorie($categorieId)
            ->actif()
            ->whereHas('parametres.typeResultat', function ($q) {
                $q->where('libelle', 'TEXTE_LIBRE');
            })
            ->with(['prestation'])
            ->orderBy('libelle')
            ->get();
    }

    /**
     * Vérifie si un code examen TEXTE_LIBRE existe
     */
    public function codeExamenTexteLibreExists(string $code, ?int $excludeId = null): bool
    {
        $query = Examen::where('code', strtoupper($code))
            ->whereHas('parametres.typeResultat', function ($q) {
                $q->where('libelle', 'TEXTE_LIBRE');
            });

        if ($excludeId) {
            $query->where('id', '!=', $excludeId);
        }

        return $query->exists();
    }

    /**
     * Duplique un examen TEXTE_LIBRE
     */
    public function duplicateExamenTexteLibre(int $id): Examen
    {
        return DB::transaction(function () use ($id) {
            $original = $this->getExamenTexteLibreById($id);

            // Créer un nouveau code unique
            $newCode = $this->generateUniqueCodeTexteLibre($original->code);

            $newData = [
                'examen' => array_merge($original->toArray(), [
                    'code' => $newCode,
                    'libelle' => $original->libelle . ' (Copie)',
                    'actif' => false // Nouvelle copie inactive par défaut
                ]),
                'parametres' => [],
                'conditions_preanalytiques' => [],
                'protocoles_examens' => []
            ];

            // Dupliquer les paramètres et leurs relations (spécifique TEXTE_LIBRE)
            foreach ($original->parametres as $parametre) {
                $parametreData = [
                    'parametre' => $parametre->toArray(),
                    'configuration' => $parametre->configuration ? $parametre->configuration->toArray() : null,
                    'liaison_examen' => $parametre->pivot->toArray(),
                    'modeles_commentaires' => $parametre->modelesCommentaires->toArray()
                ];

                $newData['parametres'][] = $parametreData;
            }

            // Dupliquer les conditions préanalytiques
            foreach ($original->conditionsPreanalytiques as $condition) {
                $newData['conditions_preanalytiques'][] = $condition->toArray();
            }

            // Dupliquer les protocoles d'examens
            foreach ($original->protocolesExamens as $protocole) {
                $newData['protocoles_examens'][] = $protocole->toArray();
            }

            return $this->createExamenTexteLibre($newData);
        });
    }

    /**
     * Génère un code unique basé sur un code existant pour TEXTE_LIBRE
     */
    private function generateUniqueCodeTexteLibre(string $baseCode): string
    {
        $counter = 1;
        $newCode = $baseCode . '_TL_' . $counter;

        while ($this->codeExamenTexteLibreExists($newCode)) {
            $counter++;
            $newCode = $baseCode . '_TL_' . $counter;
        }

        return $newCode;
    }

    /**
     * Récupère les paramètres d'un examen TEXTE_LIBRE
     */
    public function getExamenTexteLibreParametres(int $examenId): Collection
    {
        $examen = Examen::findOrFail($examenId);
        return $examen->parametres()->with([
            'typeResultat',
            'methodeAnalyse',
            'configuration',
            'modelesCommentaires'
        ])->whereHas('typeResultat', function ($q) {
            $q->where('libelle', 'TEXTE_LIBRE');
        })->get();
    }

    /**
     * Met à jour les paramètres d'un examen TEXTE_LIBRE
     */
    public function updateExamenTexteLibreParametres(int $examenId, array $parametres): Examen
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

            return $this->getExamenTexteLibreById($examenId);
        });
    }

    /**
     * Récupère les conditions préanalytiques d'un examen TEXTE_LIBRE
     */
    public function getConditionsPreanalytiquesTexteLibre(int $examenId): Collection
    {
        return ConditionPreanalytique::where('examen_id', $examenId)
            ->orderBy('obligatoire', 'desc')
            ->orderBy('type_condition')
            ->get();
    }

    /**
     * Récupère les protocoles d'examens d'un examen TEXTE_LIBRE
     */
    public function getProtocolesExamens(int $examenId): Collection
    {
        return ProtocoleExamen::where('examen_id', $examenId)
            ->orderBy('ordre_execution')
            ->orderBy('titre')
            ->get();
    }

    /**
     * Met à jour les protocoles d'examens d'un examen TEXTE_LIBRE
     */
    public function updateProtocolesExamens(int $examenId, array $protocoles): Examen
    {
        return DB::transaction(function () use ($examenId, $protocoles) {
            $examen = Examen::findOrFail($examenId);

            // Supprimer les anciens protocoles
            ProtocoleExamen::where('examen_id', $examenId)->delete();

            // Créer les nouveaux protocoles
            foreach ($protocoles as $protocoleData) {
                $protocoleData['examen_id'] = $examenId;
                $protocoleData['actif'] = $protocoleData['actif'] ?? true;
                ProtocoleExamen::create($protocoleData);
            }

            return $this->getExamenTexteLibreById($examenId);
        });
    }

    /**
     * Récupère les modèles de commentaires d'un examen TEXTE_LIBRE
     */
    public function getModelesCommentairesTexteLibre(int $examenId): Collection
    {
        return ModeleCommentaire::where('examen_id', $examenId)
            ->with(['parametreAnalyse'])
            ->orderBy('type_commentaire')
            ->orderBy('libelle')
            ->get();
    }

    /**
     * Génère un template de protocole basé sur les paramètres de l'examen
     */
    public function generateProtocoleTemplate(int $examenId): array
    {
        $examen = $this->getExamenTexteLibreById($examenId);

        $etapes = [];
        $ordre = 1;

        // Étapes basées sur les paramètres
        foreach ($examen->parametres as $parametre) {
            $etapes[] = [
                'ordre' => $ordre++,
                'titre' => "Saisie : {$parametre->libelle}",
                'description' => "Saisir les données pour le paramètre {$parametre->libelle}",
                'duree_minutes' => 5,
                'obligatoire' => $parametre->pivot->obligatoire ?? true,
                'materiel_requis' => [],
                'precautions' => $parametre->description ?? 'Aucune précaution particulière'
            ];
        }

        // Étapes communes
        $etapes[] = [
            'ordre' => $ordre++,
            'titre' => 'Validation des données',
            'description' => 'Vérifier la cohérence et la qualité des données saisies',
            'duree_minutes' => 3,
            'obligatoire' => true,
            'materiel_requis' => [],
            'precautions' => 'Contrôler la pertinence clinique des résultats'
        ];

        $etapes[] = [
            'ordre' => $ordre,
            'titre' => 'Finalisation du rapport',
            'description' => 'Générer et valider le rapport final',
            'duree_minutes' => 2,
            'obligatoire' => true,
            'materiel_requis' => [],
            'precautions' => 'Vérifier l\'exhaustivité du rapport'
        ];

        return [
            'titre' => "Protocole pour {$examen->libelle}",
            'description' => "Protocole automatiquement généré pour l'examen TEXTE_LIBRE {$examen->libelle}",
            'etapes_protocole' => json_encode($etapes),
            'duree_estimee_minutes' => array_sum(array_column($etapes, 'duree_minutes')),
            'niveau_complexite' => count($etapes) > 5 ? 'Complexe' : (count($etapes) > 3 ? 'Moyen' : 'Simple'),
            'materiel_requis' => json_encode([]),
            'precautions_particulieres' => 'Protocole généré automatiquement - à adapter selon les besoins spécifiques'
        ];
    }

    /**
     * Récupère les suggestions de modèles de commentaires basées sur l'historique
     */
    public function getSuggestionsCommentaires(int $examenId): array
    {
        $examen = $this->getExamenTexteLibreById($examenId);

        // Suggestions basées sur la catégorie d'examen
        $suggestions = [];

        $categories_suggestions = [
            'Technique' => [
                'Technique standard appliquée',
                'Procédure réalisée selon protocole',
                'Contrôles qualité conformes'
            ],
            'Clinique' => [
                'Résultat cohérent avec la clinique',
                'Interprétation en contexte clinique nécessaire',
                'Corrélation avec les autres paramètres recommandée'
            ],
            'Recommandation' => [
                'Contrôle recommandé dans 3 mois',
                'Suivi médical conseillé',
                'Investigations complémentaires à envisager'
            ],
            'Conclusion' => [
                'Examen normal',
                'Anomalie détectée nécessitant investigation',
                'Résultat à interpréter en contexte clinique'
            ]
        ];

        foreach ($categories_suggestions as $type => $textes) {
            $suggestions[$type] = array_map(function($texte) use ($type) {
                return [
                    'libelle' => substr($texte, 0, 50) . (strlen($texte) > 50 ? '...' : ''),
                    'texte_modele' => $texte,
                    'type_commentaire' => $type,
                    'niveau_alerte' => 'Normal',
                    'actif' => true
                ];
            }, $textes);
        }

        return $suggestions;
    }

    /**
     * Exporte un examen TEXTE_LIBRE en format JSON
     */
    public function exportExamenTexteLibre(int $id): array
    {
        $examen = $this->getExamenTexteLibreById($id);

        $export = [
            'version' => '1.0',
            'type' => 'EXAMEN_TEXTE_LIBRE',
            'date_export' => now()->toISOString(),
            'examen' => $examen->toArray(),
            'prestation' => $examen->prestation ? $examen->prestation->toArray() : null,
            'parametres' => [],
            'conditions_preanalytiques' => $examen->conditionsPreanalytiques->toArray(),
            'protocoles_examens' => $examen->protocolesExamens->toArray()
        ];

        // Exporter les paramètres avec leurs relations
        foreach ($examen->parametres as $parametre) {
            $export['parametres'][] = [
                'parametre' => $parametre->toArray(),
                'configuration' => $parametre->configuration ? $parametre->configuration->toArray() : null,
                'liaison_examen' => $parametre->pivot->toArray(),
                'modeles_commentaires' => $parametre->modelesCommentaires->toArray()
            ];
        }

        return $export;
    }

    /**
     * Importe un examen TEXTE_LIBRE depuis un format JSON
     */
    public function importExamenTexteLibre(array $examenData, array $options = []): Examen
    {
        return DB::transaction(function () use ($examenData, $options) {
            // Valider le format
            if (!isset($examenData['type']) || $examenData['type'] !== 'EXAMEN_TEXTE_LIBRE') {
                throw new Exception('Format d\'import invalide pour un examen TEXTE_LIBRE');
            }

            // Adapter les données pour la création
            $createData = [
                'examen' => $examenData['examen'],
                'prestation' => $examenData['prestation'] ?? [],
                'parametres' => $examenData['parametres'] ?? [],
                'conditions_preanalytiques' => $examenData['conditions_preanalytiques'] ?? [],
                'protocoles_examens' => $examenData['protocoles_examens'] ?? []
            ];

            // Appliquer les surcharges
            if (!empty($options['override_code'])) {
                $createData['examen']['code'] = $options['override_code'];
            }

            if (!empty($options['override_libelle'])) {
                $createData['examen']['libelle'] = $options['override_libelle'];
            }

            // Nettoyer les IDs pour éviter les conflits
            unset($createData['examen']['id']);
            if (isset($createData['prestation']['id'])) {
                unset($createData['prestation']['id']);
            }

            // Nettoyer les IDs des relations
            foreach ($createData['parametres'] as &$paramData) {
                if (isset($paramData['parametre']['id'])) {
                    unset($paramData['parametre']['id']);
                }
                if (isset($paramData['configuration']['id'])) {
                    unset($paramData['configuration']['id']);
                }
                foreach ($paramData['modeles_commentaires'] as &$modele) {
                    if (isset($modele['id'])) {
                        unset($modele['id']);
                    }
                }
            }

            foreach ($createData['conditions_preanalytiques'] as &$condition) {
                if (isset($condition['id'])) {
                    unset($condition['id']);
                }
            }

            foreach ($createData['protocoles_examens'] as &$protocole) {
                if (isset($protocole['id'])) {
                    unset($protocole['id']);
                }
            }

            return $this->createExamenTexteLibre($createData);
        });
    }
}