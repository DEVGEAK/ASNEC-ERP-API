<?php

namespace Asnec\Referentiels\App\Services;

use Asnec\Referentiels\App\Interfaces\SymptomeAnalysisInterface;
use Asnec\Referentiels\App\Models\PropositionHypothese;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

/**
 * Service d'analyse des symptômes pour suggérer des pathologies probables
 *
 * Ce service analyse les symptômes saisis par l'utilisateur et retourne
 * les hypothèses de pathologies les plus probables basées sur un système de scoring avancé.
 */
class SymptomeAnalysisService implements SymptomeAnalysisInterface
{
    /**
     * Obtient les N hypothèses de pathologies les plus probables
     *
     * Algorithme de scoring :
     * 1. Pour chaque proposition d'hypothèse active :
     *    - Vérifie si tous les symptômes obligatoires sont présents
     *    - Calcule le score basé sur les poids des symptômes correspondants
     *    - Applique un bonus selon l'ordre d'importance
     * 2. Filtre les propositions qui atteignent le score_seuil
     * 3. Trie par score décroissant et retourne le top N
     *
     * @param array $symptomesIds Liste des IDs des symptômes observés chez le patient
     * @param int $limit Nombre d'hypothèses à retourner (par défaut 3)
     * @return Collection Collection ordonnée des hypothèses (sans protocoles complets)
     *
     * @throws \Exception En cas d'erreur lors de l'analyse
     */
    public function getTopHypotheses(array $symptomesIds, int $limit = 3): Collection
    {
        try {
            Log::info('Début de l\'analyse des symptômes', ['symptomes' => $symptomesIds]);

            // 1. Récupérer toutes les propositions d'hypothèses actives avec leurs relations minimales
            $propositions = PropositionHypothese::with([
                'pathologie.categoriePathologie',
                'symptomes.categorieSymptome',
            ])
            ->where('actif', true)
            ->get();

            Log::info('Propositions récupérées', ['count' => $propositions->count()]);

            // 2. Analyser chaque proposition et calculer le score
            $resultats = collect();

            foreach ($propositions as $proposition) {
                $analyse = $this->analyserHypothese($proposition, $symptomesIds);

                // Ne garder que les propositions qui atteignent ou dépassent le score seuil
                if ($analyse['score'] >= $proposition->score_seuil) {
                    $resultats->push($analyse);
                }
            }

            Log::info('Analyse terminée', [
                'propositions_analysees' => $propositions->count(),
                'resultats_valides' => $resultats->count()
            ]);

            // 3. Trier par score décroissant et prendre les N premiers
            return $resultats
                ->sortByDesc('score')
                ->take($limit)
                ->values(); // Reset les clés de collection

        } catch (\Exception $e) {
            Log::error('Erreur lors de l\'analyse des symptômes', [
                'message' => $e->getMessage(),
                'trace' => $e->getTraceAsString()
            ]);
            throw $e;
        }
    }

    /**
     * Obtient l'assistant de consultation complet pour une pathologie spécifique
     *
     * @param int $pathologieId ID de la pathologie
     * @return array|null Données complètes de l'assistant de consultation ou null si non trouvé
     *
     * @throws \Exception En cas d'erreur lors de la récupération
     */
    public function getAssistantConsultationByPathologie(int $pathologieId): ?array
    {
        try {
            Log::info('Récupération de l\'assistant de consultation', ['pathologie_id' => $pathologieId]);

            // Récupérer la proposition d'hypothèse active pour cette pathologie avec toutes les relations
            $proposition = PropositionHypothese::with([
                'pathologie.categoriePathologie',
                'symptomes.categorieSymptome',
                'assistantConsultation.protocoles.prescriptions.prestation',
                'assistantConsultation.protocoles.examens.prestation',
                'assistantConsultation.protocoles.soins.prestation',
                'assistantConsultation.protocoles.medicamentsAlternatifs',
                'assistantConsultation.protocoles.sourceProtocole',
                'assistantConsultation.protocoles.versionProtocole',
            ])
            ->where('pathologie_id', $pathologieId)
            ->where('actif', true)
            ->first();

            if (!$proposition || !$proposition->assistantConsultation) {
                Log::warning('Aucun assistant de consultation trouvé', ['pathologie_id' => $pathologieId]);
                return null;
            }

            $assistantConsultation = $proposition->assistantConsultation;
            $protocole = $assistantConsultation->protocoles->first();

            // Construire la réponse complète
            $result = [
                'id' => $assistantConsultation->id,
                'nom' => $assistantConsultation->nom,
                'description' => $assistantConsultation->description,
                'actif' => $assistantConsultation->actif,
                'protocole' => $protocole ? $this->buildProtocoleData($protocole) : null,
            ];

            Log::info('Assistant de consultation récupéré avec succès', [
                'pathologie_id' => $pathologieId,
                'assistant_id' => $assistantConsultation->id
            ]);

            return $result;

        } catch (\Exception $e) {
            Log::error('Erreur lors de la récupération de l\'assistant de consultation', [
                'message' => $e->getMessage(),
                'trace' => $e->getTraceAsString(),
                'pathologie_id' => $pathologieId
            ]);
            throw $e;
        }
    }

    /**
     * Analyse une hypothèse de pathologie spécifique et calcule son score
     * Version simplifiée qui ne retourne que les informations essentielles (sans protocole complet)
     *
     * Calcul du score :
     * - Base : Somme des poids des symptômes correspondants
     * - Bonus : Facteur basé sur l'ordre d'importance (symptômes importants = bonus)
     * - Pénalité : Si un symptôme obligatoire manque, score = 0
     *
     * @param PropositionHypothese $proposition La proposition à analyser
     * @param array $symptomesIds Les symptômes observés
     * @return array Données simplifiées de l'hypothèse (pathologie, score, correspondance)
     */
    private function analyserHypothese(PropositionHypothese $proposition, array $symptomesIds): array
    {
        $score = 0;
        $symptomesCorrespondants = collect();
        $symptomesManquants = collect();
        $presenceObligatoireRespectee = true;

        // Parcourir les symptômes de la proposition
        foreach ($proposition->symptomes as $symptome) {
            $pivot = $symptome->pivot; // Données de la table pivot
            
            if (in_array($symptome->id, $symptomesIds)) {
                // Symptôme présent chez le patient
                $symptomesCorrespondants->push([
                    'id' => $symptome->id,
                    'name' => $symptome->name,
                    'slug' => $symptome->slug ?? null,
                    'description' => $symptome->description ?? null,
                    'poids' => $pivot->poids,
                    'ordre_importance' => $pivot->ordre_importance,
                    'commentaire' => $pivot->commentaire,
                ]);

                // Calcul du score de base (poids du symptôme)
                $scoreSymptome = (float) $pivot->poids;

                // Bonus basé sur l'ordre d'importance (plus important = plus de bonus)
                // Formule : poids * (1 + (10 - ordre_importance) * 0.05)
                // Ordre 1 = +45% bonus, Ordre 5 = +25% bonus, Ordre 10 = 0% bonus
                if ($pivot->ordre_importance > 0) {
                    $bonusImportance = (10 - $pivot->ordre_importance) * 0.05;
                    $scoreSymptome *= (1 + max(0, $bonusImportance));
                }

                $score += $scoreSymptome;

            } else {
                // Symptôme absent chez le patient
                if ($pivot->presence_obligatoire) {
                    // Si un symptôme obligatoire manque, la pathologie est éliminée
                    $presenceObligatoireRespectee = false;
                    $symptomesManquants->push([
                        'id' => $symptome->id,
                        'name' => $symptome->name,
                        'slug' => $symptome->slug ?? null,
                        'obligatoire' => true,
                    ]);
                }
            }
        }

        // Si un symptôme obligatoire manque, score = 0
        if (!$presenceObligatoireRespectee) {
            $score = 0;
        }

        // Calcul du pourcentage de correspondance
        $totalSymptomes = $proposition->symptomes->count();
        $pourcentageCorrespondance = $totalSymptomes > 0
            ? round(($symptomesCorrespondants->count() / $totalSymptomes) * 100, 2)
            : 0;

        // Retourner uniquement les informations essentielles (sans protocole complet)
        return [
            'pathologie' => [
                'id' => $proposition->pathologie->id,
                'name' => $proposition->pathologie->name ?? 'Pathologie inconnue',
                'slug' => $proposition->pathologie->slug ?? null,
                'description' => $proposition->pathologie->description ?? null,
                'gravite' => $proposition->pathologie->gravite ?? null,
            ],
            'score' => round($score, 2),
            'score_seuil' => (float) $proposition->score_seuil,
            'score_atteint' => $score >= $proposition->score_seuil,
            'type_presomption' => $proposition->type_presomption,
            'pourcentage_correspondance' => $pourcentageCorrespondance,
            'symptomes_correspondants' => $symptomesCorrespondants->toArray(),
            'presence_obligatoire_respectee' => $presenceObligatoireRespectee,
        ];
    }

    /**
     * Construit les données du protocole de manière structurée
     *
     * @param mixed $protocoleModel Le modèle protocole avec ses relations
     * @return array Données structurées du protocole
     */
    private function buildProtocoleData($protocoleModel): array
    {
        return [
            'id' => $protocoleModel->id,
            'nom' => $protocoleModel->nom,
            'source' => $protocoleModel->sourceProtocole ? [
                'id' => $protocoleModel->sourceProtocole->id,
                'nom' => $protocoleModel->sourceProtocole->nom,
                'code' => $protocoleModel->sourceProtocole->code,
            ] : null,
            'version' => $protocoleModel->versionProtocole ? [
                'id' => $protocoleModel->versionProtocole->id,
                'nom' => $protocoleModel->versionProtocole->nom,
                'code' => $protocoleModel->versionProtocole->code,
            ] : null,
            'medicaments' => $protocoleModel->prescriptions->map(function ($prescription) {
                return [
                    'prestation' => $prescription->prestation ? [
                        'id' => $prescription->prestation->id,
                        'name' => $prescription->prestation->name,
                        'code_prestation' => $prescription->prestation->code_prestation ?? null,
                        'designation_commerciale' => $prescription->prestation->designation_commerciale ?? null,
                        'description' => $prescription->prestation->description ?? null,
                    ] : null,
                    'posologie' => $prescription->posologie,
                    'duree_jours' => $prescription->duree_jours,
                    'voie_administration' => $prescription->voie_administration,
                    'condition_prescription' => $prescription->condition_prescription,
                ];
            })->toArray(),
            'examens' => $protocoleModel->examens->map(function ($examen) {
                return [
                    'prestation' => $examen->prestation ? [
                        'id' => $examen->prestation->id,
                        'name' => $examen->prestation->name,
                        'code_prestation' => $examen->prestation->code_prestation ?? null,
                        'designation_commerciale' => $examen->prestation->designation_commerciale ?? null,
                        'description' => $examen->prestation->description ?? null,
                    ] : null,
                    'renseignements_cliniques' => $examen->renseignements_cliniques,
                    'indication' => $examen->indication,
                    'niveau_priorite' => $examen->niveau_priorite,
                    'ordre' => $examen->ordre,
                ];
            })->sortBy('ordre')->values()->toArray(),
            'soins' => $protocoleModel->soins->map(function ($soin) {
                return [
                    'prestation' => $soin->prestation ? [
                        'id' => $soin->prestation->id,
                        'name' => $soin->prestation->name,
                        'code_prestation' => $soin->prestation->code_prestation ?? null,
                        'designation_commerciale' => $soin->prestation->designation_commerciale ?? null,
                        'description' => $soin->prestation->description ?? null,
                    ] : null,
                    'instruction_specifique' => $soin->instruction_specifique,
                    'frequence_par_jour' => $soin->frequence_par_jour,
                    'duree_jours' => $soin->duree_jours,
                    'niveau_priorite' => $soin->niveau_priorite,
                    'ordre' => $soin->ordre,
                ];
            })->sortBy('ordre')->values()->toArray(),
            'medicaments_alternatifs' => $protocoleModel->medicamentsAlternatifs->map(function ($prestation) {
                return [
                    'id' => $prestation->id,
                    'name' => $prestation->name,
                    'code_prestation' => $prestation->code_prestation ?? null,
                    'designation_commerciale' => $prestation->designation_commerciale ?? null,
                    'description' => $prestation->description ?? null,
                ];
            })->toArray(),
        ];
    }
}

