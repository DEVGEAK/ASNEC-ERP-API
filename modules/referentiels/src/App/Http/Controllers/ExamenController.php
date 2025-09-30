<?php

namespace Asnec\Referentiels\App\Http\Controllers;

use App\Http\Controllers\ApiResponse;
use Asnec\Referentiels\App\Http\Request\StoreExamenRequest;
use Asnec\Referentiels\App\Http\Request\UpdateExamenRequest;
use Asnec\Referentiels\App\Models\Examen;
use Asnec\Referentiels\App\Services\ExamenService;
use Exception;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class ExamenController extends ApiResponse
{
    protected ExamenService $examenService;

    public function __construct(ExamenService $examenService)
    {
        $this->examenService = $examenService;
    }

    /**
     * Affiche la liste des examens
     */
    public function index(Request $request): \Illuminate\Http\JsonResponse
    {
        try {
            $filters = $request->only(['actif', 'type_examen', 'categorie_examen_id', 'a_jeun_requis', 'search']);
            $examens = $this->examenService->filterExamens($filters);
            return $this->sendSuccessResponse("Liste des examens", $examens);
        } catch (Exception $e) {
            return $this->sendErrorResponse($e);
        }
    }

    /**
     * Affiche un examen spécifique avec ses relations
     */
    public function show($id): \Illuminate\Http\JsonResponse
    {
        try {
            $examen = $this->examenService->getExamenById($id);
            return $this->sendSuccessResponse("Examen trouvé", $examen);
        } catch (Exception $e) {
            \Log::error('❌ Erreur dans show controller:', ['error' => $e->getMessage()]);
            return $this->sendErrorResponse($e);
        }
    }

    /**
     * Crée un nouvel examen avec toutes ses données complexes
     */
    public function store(StoreExamenRequest $request): \Illuminate\Http\JsonResponse
    {
        try {
            $examen = $this->examenService->createExamen($request->validated());
            return $this->sendSuccessResponse("Examen créé avec succès", $examen, 201);
        } catch (Exception $e) {
            return $this->sendErrorResponse($e);
        }
    }

    /**
     * Met à jour un examen existant
     */
    public function update(UpdateExamenRequest $request, $id): \Illuminate\Http\JsonResponse
    {
        try {
            $examen = $this->examenService->updateExamen($request->validated(), $id);
            return $this->sendSuccessResponse("Examen modifié avec succès", $examen);
        } catch (Exception $e) {
            return $this->sendErrorResponse($e);
        }
    }

    /**
     * Supprime un examen
     */
    public function destroy($id): \Illuminate\Http\JsonResponse
    {
        try {
            return DB::transaction(function () use ($id) {
                $examen = Examen::findOrFail($id);

                // Supprimer l'examen (cascade des relations géré dans le service)
                $this->examenService->deleteExamen($id);

                return $this->sendSuccessResponse("Examen supprimé avec succès", $examen);
            });
        } catch (Exception $e) {
            return $this->sendErrorResponse($e);
        }
    }

    /**
     * Récupère uniquement les examens actifs
     */
    public function active(): \Illuminate\Http\JsonResponse
    {
        try {
            $examens = $this->examenService->getActiveExamens();
            return $this->sendSuccessResponse("Examens actifs", $examens);
        } catch (Exception $e) {
            return $this->sendErrorResponse($e);
        }
    }

    /**
     * Recherche des examens selon des critères
     */
    public function search(Request $request): \Illuminate\Http\JsonResponse
    {
        try {
            $criteria = $request->only(['libelle', 'code', 'type_examen', 'categorie_examen_id', 'actif']);
            $examens = $this->examenService->searchExamens($criteria);
            return $this->sendSuccessResponse("Résultats de la recherche", $examens);
        } catch (Exception $e) {
            return $this->sendErrorResponse($e);
        }
    }

    /**
     * Récupère les statistiques des examens
     */
    public function statistics(): \Illuminate\Http\JsonResponse
    {
        try {
            $stats = $this->examenService->getStatistics();
            return $this->sendSuccessResponse("Statistiques des examens", $stats);
        } catch (Exception $e) {
            return $this->sendErrorResponse($e);
        }
    }

    /**
     * Active ou désactive un examen
     */
    public function toggleStatus($id): \Illuminate\Http\JsonResponse
    {
        try {
            $examen = $this->examenService->toggleStatus($id);
            $status = $examen->actif ? 'activé' : 'désactivé';
            return $this->sendSuccessResponse("Examen {$status} avec succès", $examen);
        } catch (Exception $e) {
            return $this->sendErrorResponse($e);
        }
    }

    /**
     * Récupère les examens par catégorie
     */
    public function getByCategorie($categorieId): \Illuminate\Http\JsonResponse
    {
        try {
            $examens = $this->examenService->getExamensByCategorie($categorieId);
            return $this->sendSuccessResponse("Examens pour la catégorie", $examens);
        } catch (Exception $e) {
            return $this->sendErrorResponse($e);
        }
    }

    /**
     * Vérifie si un code examen existe déjà
     */
    public function checkCodeExamen(Request $request): \Illuminate\Http\JsonResponse
    {
        try {
            $codeExamen = $request->input('code');
            $excludeId = $request->input('exclude_id');

            $exists = $this->examenService->codeExamenExists($codeExamen, $excludeId);

            return $this->sendSuccessResponse("Vérification du code examen", [
                'exists' => $exists,
                'code' => $codeExamen
            ]);
        } catch (Exception $e) {
            return $this->sendErrorResponse($e);
        }
    }

    /**
     * Duplique un examen existant
     */
    public function duplicate($id): \Illuminate\Http\JsonResponse
    {
        try {
            $nouvelExamen = $this->examenService->duplicateExamen($id);
            return $this->sendSuccessResponse("Examen dupliqué avec succès", $nouvelExamen);
        } catch (Exception $e) {
            return $this->sendErrorResponse($e);
        }
    }

    /**
     * Récupère les options pour les formulaires
     */
    public function getOptions(): \Illuminate\Http\JsonResponse
    {
        try {
            $options = [
                'type_examen' => Examen::TYPE_EXAMEN_OPTIONS,
                'niveau_alerte' => ['Normal', 'Attention', 'Alerte', 'Critique'],
                'type_commentaire' => ['Technique', 'Clinique', 'Recommandation', 'Conclusion'],
                'type_condition' => ['JEJUNE', 'HEURE_PRELEVEMENT', 'MEDICAMENT', 'ACTIVITE_PHYSIQUE', 'HYDRATATION', 'AUTRE'],
                'sexe_options' => ['M', 'F', 'Tous'],
                'format_saisie' => ['input_number', 'input_text', 'select', 'textarea']
            ];

            return $this->sendSuccessResponse("Options pour les formulaires", $options);
        } catch (Exception $e) {
            return $this->sendErrorResponse($e);
        }
    }

    /**
     * Récupère les paramètres d'un examen
     */
    public function getParametres($id): \Illuminate\Http\JsonResponse
    {
        try {
            $parametres = $this->examenService->getExamenParametres($id);
            return $this->sendSuccessResponse("Paramètres de l'examen", $parametres);
        } catch (Exception $e) {
            return $this->sendErrorResponse($e);
        }
    }

    /**
     * Met à jour les paramètres d'un examen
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

            $examen = $this->examenService->updateExamenParametres($id, $request->input('parametres'));
            return $this->sendSuccessResponse("Paramètres mis à jour", $examen);
        } catch (Exception $e) {
            return $this->sendErrorResponse($e);
        }
    }

    /**
     * Récupère les conditions préanalytiques d'un examen
     */
    public function getConditionsPreanalytiques($id): \Illuminate\Http\JsonResponse
    {
        try {
            $conditions = $this->examenService->getConditionsPreanalytiques($id);
            return $this->sendSuccessResponse("Conditions préanalytiques", $conditions);
        } catch (Exception $e) {
            return $this->sendErrorResponse($e);
        }
    }

    /**
     * Valide un examen pour sa mise en production
     */
    public function validateForProduction($id): \Illuminate\Http\JsonResponse
    {
        try {
            $validation = $this->examenService->validateExamenForProduction($id);
            return $this->sendSuccessResponse("Validation de l'examen", $validation);
        } catch (Exception $e) {
            return $this->sendErrorResponse($e);
        }
    }
}