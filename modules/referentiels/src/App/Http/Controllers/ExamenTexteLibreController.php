<?php

namespace Asnec\Referentiels\App\Http\Controllers;

use App\Http\Controllers\ApiResponse;
use Asnec\Referentiels\App\Http\Request\StoreExamenTexteLibreRequest;
use Asnec\Referentiels\App\Http\Request\UpdateExamenTexteLibreRequest;
use Asnec\Referentiels\App\Models\Examen;
use Asnec\Referentiels\App\Services\ExamenTexteLibreService;
use Exception;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class ExamenTexteLibreController extends ApiResponse
{
    protected ExamenTexteLibreService $examenTexteLibreService;

    public function __construct(ExamenTexteLibreService $examenTexteLibreService)
    {
        $this->examenTexteLibreService = $examenTexteLibreService;
    }

    /**
     * Affiche la liste des examens TEXTE_LIBRE
     */
    public function index(Request $request): \Illuminate\Http\JsonResponse
    {
        try {
            $filters = $request->only(['actif', 'type_examen', 'categorie_examen_id', 'a_jeun_requis', 'search']);
            $examens = $this->examenTexteLibreService->filterExamensTexteLibre($filters);
            return $this->sendSuccessResponse("Liste des examens TEXTE_LIBRE", $examens);
        } catch (Exception $e) {
            return $this->sendErrorResponse($e);
        }
    }

    /**
     * Affiche un examen TEXTE_LIBRE spécifique avec ses relations
     */
    public function show($id): \Illuminate\Http\JsonResponse
    {
        try {
            $examen = $this->examenTexteLibreService->getExamenTexteLibreById($id);
            return $this->sendSuccessResponse("Examen TEXTE_LIBRE trouvé", $examen);
        } catch (Exception $e) {
            \Log::error('❌ Erreur dans show controller TEXTE_LIBRE:', ['error' => $e->getMessage()]);
            return $this->sendErrorResponse($e);
        }
    }

    /**
     * Crée un nouvel examen TEXTE_LIBRE avec toutes ses données complexes
     */
    public function store(StoreExamenTexteLibreRequest $request): \Illuminate\Http\JsonResponse
    {
        try {
            \Log::info('🚀 Début création examen TEXTE_LIBRE', ['data' => $request->validated()]);
            $examen = $this->examenTexteLibreService->createExamenTexteLibre($request->validated());
            return $this->sendSuccessResponse("Examen TEXTE_LIBRE créé avec succès", $examen, 201);
        } catch (Exception $e) {
            \Log::error('❌ Erreur création examen TEXTE_LIBRE:', ['error' => $e->getMessage()]);
            return $this->sendErrorResponse($e);
        }
    }

    /**
     * Met à jour un examen TEXTE_LIBRE existant
     */
    public function update(UpdateExamenTexteLibreRequest $request, $id): \Illuminate\Http\JsonResponse
    {
        try {
            \Log::info('🔄 Début mise à jour examen TEXTE_LIBRE', ['id' => $id, 'data' => $request->validated()]);
            $examen = $this->examenTexteLibreService->updateExamenTexteLibre($request->validated(), $id);
            return $this->sendSuccessResponse("Examen TEXTE_LIBRE modifié avec succès", $examen);
        } catch (Exception $e) {
            \Log::error('❌ Erreur mise à jour examen TEXTE_LIBRE:', ['id' => $id, 'error' => $e->getMessage()]);
            return $this->sendErrorResponse($e);
        }
    }

    /**
     * Supprime un examen TEXTE_LIBRE
     */
    public function destroy($id): \Illuminate\Http\JsonResponse
    {
        try {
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

                // Supprimer l'examen via le service principal (cascade géré par les foreign keys)
                $this->examenTexteLibreService->deleteExamenTexteLibre($id);

                return $this->sendSuccessResponse("Examen TEXTE_LIBRE supprimé avec succès", $examen);
            });
        } catch (Exception $e) {
            \Log::error('❌ Erreur suppression examen TEXTE_LIBRE:', ['id' => $id, 'error' => $e->getMessage()]);
            return $this->sendErrorResponse($e);
        }
    }

    /**
     * Récupère uniquement les examens TEXTE_LIBRE actifs
     */
    public function active(): \Illuminate\Http\JsonResponse
    {
        try {
            $examens = $this->examenTexteLibreService->getActiveExamensTexteLibre();
            return $this->sendSuccessResponse("Examens TEXTE_LIBRE actifs", $examens);
        } catch (Exception $e) {
            return $this->sendErrorResponse($e);
        }
    }

    /**
     * Recherche des examens TEXTE_LIBRE selon des critères
     */
    public function search(Request $request): \Illuminate\Http\JsonResponse
    {
        try {
            $criteria = $request->only(['libelle', 'code', 'type_examen', 'categorie_examen_id', 'actif']);
            $examens = $this->examenTexteLibreService->searchExamensTexteLibre($criteria);
            return $this->sendSuccessResponse("Résultats de la recherche TEXTE_LIBRE", $examens);
        } catch (Exception $e) {
            return $this->sendErrorResponse($e);
        }
    }

    /**
     * Récupère les statistiques des examens TEXTE_LIBRE
     */
    public function statistics(): \Illuminate\Http\JsonResponse
    {
        try {
            $stats = $this->examenTexteLibreService->getStatisticsTexteLibre();
            return $this->sendSuccessResponse("Statistiques des examens TEXTE_LIBRE", $stats);
        } catch (Exception $e) {
            return $this->sendErrorResponse($e);
        }
    }

    /**
     * Active ou désactive un examen TEXTE_LIBRE
     */
    public function toggleStatus($id): \Illuminate\Http\JsonResponse
    {
        try {
            $examen = $this->examenTexteLibreService->toggleStatusTexteLibre($id);
            $status = $examen->actif ? 'activé' : 'désactivé';
            return $this->sendSuccessResponse("Examen TEXTE_LIBRE {$status} avec succès", $examen);
        } catch (Exception $e) {
            return $this->sendErrorResponse($e);
        }
    }

    /**
     * Récupère les examens TEXTE_LIBRE par catégorie
     */
    public function getByCategorie($categorieId): \Illuminate\Http\JsonResponse
    {
        try {
            $examens = $this->examenTexteLibreService->getExamensTexteLibreByCategorie($categorieId);
            return $this->sendSuccessResponse("Examens TEXTE_LIBRE pour la catégorie", $examens);
        } catch (Exception $e) {
            return $this->sendErrorResponse($e);
        }
    }

    /**
     * Vérifie si un code examen TEXTE_LIBRE existe déjà
     */
    public function checkCodeExamen(Request $request): \Illuminate\Http\JsonResponse
    {
        try {
            $codeExamen = $request->input('code');
            $excludeId = $request->input('exclude_id');

            $exists = $this->examenTexteLibreService->codeExamenTexteLibreExists($codeExamen, $excludeId);

            return $this->sendSuccessResponse("Vérification du code examen TEXTE_LIBRE", [
                'exists' => $exists,
                'code' => $codeExamen
            ]);
        } catch (Exception $e) {
            return $this->sendErrorResponse($e);
        }
    }

    /**
     * Duplique un examen TEXTE_LIBRE existant
     */
    public function duplicate($id): \Illuminate\Http\JsonResponse
    {
        try {
            $nouvelExamen = $this->examenTexteLibreService->duplicateExamenTexteLibre($id);
            return $this->sendSuccessResponse("Examen TEXTE_LIBRE dupliqué avec succès", $nouvelExamen);
        } catch (Exception $e) {
            return $this->sendErrorResponse($e);
        }
    }

    /**
     * Récupère les options spécifiques pour les formulaires TEXTE_LIBRE
     */
    public function getOptions(): \Illuminate\Http\JsonResponse
    {
        try {
            $options = [
                'type_examen' => ['Simple', 'Composite', 'Calcule', 'Tableau', 'Graphique'],
                'niveau_alerte' => ['Normal', 'Attention', 'Alerte', 'Critique'],
                'type_commentaire' => ['Technique', 'Clinique', 'Recommandation', 'Conclusion'],
                'type_condition' => ['JEJUNE', 'HEURE_PRELEVEMENT', 'MEDICAMENT', 'ACTIVITE_PHYSIQUE', 'HYDRATATION', 'AUTRE'],
                'sexe_options' => ['M', 'F', 'Tous'],
                'format_saisie' => ['textarea', 'input_text'], // Spécifique TEXTE_LIBRE
                'niveau_complexite' => ['Simple', 'Moyen', 'Complexe', 'Expert'], // Pour protocoles
                'type_materiel' => ['Consommable', 'Equipement', 'Reagent', 'Etalon'] // Pour protocoles
            ];

            return $this->sendSuccessResponse("Options pour les formulaires TEXTE_LIBRE", $options);
        } catch (Exception $e) {
            return $this->sendErrorResponse($e);
        }
    }

    /**
     * Récupère les paramètres d'un examen TEXTE_LIBRE
     */
    public function getParametres($id): \Illuminate\Http\JsonResponse
    {
        try {
            $parametres = $this->examenTexteLibreService->getExamenTexteLibreParametres($id);
            return $this->sendSuccessResponse("Paramètres de l'examen TEXTE_LIBRE", $parametres);
        } catch (Exception $e) {
            return $this->sendErrorResponse($e);
        }
    }

    /**
     * Met à jour les paramètres d'un examen TEXTE_LIBRE
     */
    public function updateParametres(Request $request, $id): \Illuminate\Http\JsonResponse
    {
        try {
            $request->validate([
                'parametres' => 'required|array',
                'parametres.*.parametre_id' => 'required|integer|exists:parametres_analyse,id',
                'parametres.*.ordre_affichage' => 'integer|min:1',
                'parametres.*.obligatoire' => 'boolean',
                'parametres.*.afficher_dans_rapport' => 'boolean'
            ]);

            $examen = $this->examenTexteLibreService->updateExamenTexteLibreParametres($id, $request->input('parametres'));
            return $this->sendSuccessResponse("Paramètres TEXTE_LIBRE mis à jour", $examen);
        } catch (Exception $e) {
            return $this->sendErrorResponse($e);
        }
    }

    /**
     * Récupère les conditions préanalytiques d'un examen TEXTE_LIBRE
     */
    public function getConditionsPreanalytiques($id): \Illuminate\Http\JsonResponse
    {
        try {
            $conditions = $this->examenTexteLibreService->getConditionsPreanalytiquesTexteLibre($id);
            return $this->sendSuccessResponse("Conditions préanalytiques TEXTE_LIBRE", $conditions);
        } catch (Exception $e) {
            return $this->sendErrorResponse($e);
        }
    }

    /**
     * Récupère les protocoles d'examens d'un examen TEXTE_LIBRE
     */
    public function getProtocolesExamens($id): \Illuminate\Http\JsonResponse
    {
        try {
            $protocoles = $this->examenTexteLibreService->getProtocolesExamens($id);
            return $this->sendSuccessResponse("Protocoles d'examens TEXTE_LIBRE", $protocoles);
        } catch (Exception $e) {
            return $this->sendErrorResponse($e);
        }
    }

    /**
     * Met à jour les protocoles d'examens d'un examen TEXTE_LIBRE
     */
    public function updateProtocolesExamens(Request $request, $id): \Illuminate\Http\JsonResponse
    {
        try {
            $request->validate([
                'protocoles_examens' => 'required|array',
                'protocoles_examens.*.titre' => 'required|string|max:200',
                'protocoles_examens.*.description' => 'required|string|max:2000',
                'protocoles_examens.*.etapes_protocole' => 'required|json',
                'protocoles_examens.*.duree_estimee_minutes' => 'nullable|integer|min:1|max:480',
                'protocoles_examens.*.niveau_complexite' => 'nullable|in:Simple,Moyen,Complexe,Expert',
                'protocoles_examens.*.ordre_execution' => 'integer|min:1',
                'protocoles_examens.*.actif' => 'boolean'
            ]);

            $examen = $this->examenTexteLibreService->updateProtocolesExamens($id, $request->input('protocoles_examens'));
            return $this->sendSuccessResponse("Protocoles d'examens mis à jour", $examen);
        } catch (Exception $e) {
            return $this->sendErrorResponse($e);
        }
    }

    /**
     * Valide un examen TEXTE_LIBRE pour sa mise en production
     */
    public function validateForProduction($id): \Illuminate\Http\JsonResponse
    {
        try {
            $validation = $this->examenTexteLibreService->validateExamenTexteLibreForProduction($id);
            return $this->sendSuccessResponse("Validation de l'examen TEXTE_LIBRE", $validation);
        } catch (Exception $e) {
            return $this->sendErrorResponse($e);
        }
    }

    /**
     * Récupère les modèles de commentaires d'un examen TEXTE_LIBRE
     */
    public function getModelesCommentaires($id): \Illuminate\Http\JsonResponse
    {
        try {
            $modeles = $this->examenTexteLibreService->getModelesCommentairesTexteLibre($id);
            return $this->sendSuccessResponse("Modèles de commentaires TEXTE_LIBRE", $modeles);
        } catch (Exception $e) {
            return $this->sendErrorResponse($e);
        }
    }

    /**
     * Génère un template de protocole basé sur les paramètres de l'examen
     */
    public function generateProtocoleTemplate($id): \Illuminate\Http\JsonResponse
    {
        try {
            $template = $this->examenTexteLibreService->generateProtocoleTemplate($id);
            return $this->sendSuccessResponse("Template de protocole généré", $template);
        } catch (Exception $e) {
            return $this->sendErrorResponse($e);
        }
    }

    /**
     * Récupère les suggestions de modèles de commentaires basées sur l'historique
     */
    public function getSuggestionsCommentaires($id): \Illuminate\Http\JsonResponse
    {
        try {
            $suggestions = $this->examenTexteLibreService->getSuggestionsCommentaires($id);
            return $this->sendSuccessResponse("Suggestions de commentaires", $suggestions);
        } catch (Exception $e) {
            return $this->sendErrorResponse($e);
        }
    }

    /**
     * Exporte un examen TEXTE_LIBRE en format JSON pour import/export
     */
    public function exportExamen($id): \Illuminate\Http\JsonResponse
    {
        try {
            $export = $this->examenTexteLibreService->exportExamenTexteLibre($id);
            return $this->sendSuccessResponse("Export examen TEXTE_LIBRE", $export);
        } catch (Exception $e) {
            return $this->sendErrorResponse($e);
        }
    }

    /**
     * Importe un examen TEXTE_LIBRE depuis un format JSON
     */
    public function importExamen(Request $request): \Illuminate\Http\JsonResponse
    {
        try {
            $request->validate([
                'examen_data' => 'required|json',
                'override_code' => 'nullable|string|max:20',
                'override_libelle' => 'nullable|string|max:200'
            ]);

            $examenData = json_decode($request->input('examen_data'), true);
            $options = [
                'override_code' => $request->input('override_code'),
                'override_libelle' => $request->input('override_libelle')
            ];

            $examen = $this->examenTexteLibreService->importExamenTexteLibre($examenData, $options);
            return $this->sendSuccessResponse("Examen TEXTE_LIBRE importé avec succès", $examen, 201);
        } catch (Exception $e) {
            return $this->sendErrorResponse($e);
        }
    }
}