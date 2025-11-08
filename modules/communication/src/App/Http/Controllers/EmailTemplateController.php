<?php

namespace Asnec\Communication\App\Http\Controllers;

use App\Http\Controllers\ApiResponse;
use Asnec\Communication\App\Models\EmailTemplate;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Facades\Log;
use Exception;

class EmailTemplateController extends ApiResponse
{
    /**
     * Récupérer tous les modèles avec pagination
     */
    public function index(Request $request): \Illuminate\Http\JsonResponse
    {
        try {
            $perPage = $request->input('per_page', 20);
            $search = $request->input('search', '');
            $category = $request->input('category', '');
            $isActive = $request->input('is_active', null);
            
            $query = EmailTemplate::query();
            
            // Recherche par nom ou sujet
            if (!empty($search)) {
                $query->where(function($q) use ($search) {
                    $q->where('name', 'LIKE', "%{$search}%")
                      ->orWhere('subject', 'LIKE', "%{$search}%")
                      ->orWhere('description', 'LIKE', "%{$search}%");
                });
            }
            
            // Filtrer par catégorie
            if (!empty($category)) {
                $query->where('category', $category);
            }
            
            // Filtrer par statut actif
            if ($isActive !== null) {
                $query->where('is_active', (bool)$isActive);
            }
            
            // Tri
            $query->orderBy('is_default', 'desc')
                  ->orderBy('is_active', 'desc')
                  ->orderBy('name', 'asc');
            
            // Pagination
            $templates = $query->paginate($perPage);

            return $this->sendSuccessResponse("Liste des modèles d'email", $templates);
        } catch (Exception $e) {
            return $this->sendErrorResponse($e);
        }
    }

    /**
     * Récupérer les modèles actifs
     */
    public function getActive(): \Illuminate\Http\JsonResponse
    {
        try {
            $templates = EmailTemplate::getActive();

            return $this->sendSuccessResponse("Liste des modèles actifs", $templates);
        } catch (Exception $e) {
            return $this->sendErrorResponse($e);
        }
    }

    /**
     * Récupérer un modèle par ID
     */
    public function show(int $id): \Illuminate\Http\JsonResponse
    {
        try {
            $template = EmailTemplate::findOrFail($id);

            return $this->sendSuccessResponse("Modèle d'email", $template);
        } catch (Exception $e) {
            return $this->sendErrorResponse($e);
        }
    }

    /**
     * Créer un nouveau modèle
     */
    public function store(Request $request): \Illuminate\Http\JsonResponse
    {
        try {
            $validator = Validator::make($request->all(), [
                'name' => 'required|string|max:255',
                'subject' => 'required|string|max:500',
                'content' => 'required|string',
                'description' => 'nullable|string',
                'category' => 'nullable|string|max:100',
                'available_variables' => 'nullable|array',
                'is_active' => 'nullable|boolean',
                'is_default' => 'nullable|boolean',
            ]);

            if ($validator->fails()) {
                return $this->sendErrorResponse('Validation échouée', $validator->errors(), 422);
            }

            $data = $validator->validated();
            $data['created_by'] = auth()->id();

            // Si ce modèle est défini comme défaut, désactiver les autres
            if ($data['is_default'] ?? false) {
                EmailTemplate::where('id', '!=', 0)->update(['is_default' => false]);
            }

            $template = EmailTemplate::create($data);

            return $this->sendSuccessResponse("Modèle créé avec succès", $template, 201);
        } catch (Exception $e) {
            Log::error('Erreur lors de la création du modèle email: ' . $e->getMessage());
            return $this->sendErrorResponse($e);
        }
    }

    /**
     * Mettre à jour un modèle
     */
    public function update(Request $request, int $id): \Illuminate\Http\JsonResponse
    {
        try {
            $template = EmailTemplate::findOrFail($id);

            $validator = Validator::make($request->all(), [
                'name' => 'sometimes|required|string|max:255',
                'subject' => 'sometimes|required|string|max:500',
                'content' => 'sometimes|required|string',
                'description' => 'nullable|string',
                'category' => 'nullable|string|max:100',
                'available_variables' => 'nullable|array',
                'is_active' => 'nullable|boolean',
                'is_default' => 'nullable|boolean',
            ]);

            if ($validator->fails()) {
                return $this->sendErrorResponse('Validation échouée', $validator->errors(), 422);
            }

            $data = $validator->validated();
            $data['updated_by'] = auth()->id();

            // Si ce modèle devient défaut, désactiver les autres
            if (isset($data['is_default']) && $data['is_default']) {
                EmailTemplate::where('id', '!=', $id)->update(['is_default' => false]);
            }

            $template->update($data);

            return $this->sendSuccessResponse("Modèle mis à jour avec succès", $template);
        } catch (Exception $e) {
            Log::error('Erreur lors de la mise à jour du modèle email: ' . $e->getMessage());
            return $this->sendErrorResponse($e);
        }
    }

    /**
     * Supprimer un modèle
     */
    public function destroy(int $id): \Illuminate\Http\JsonResponse
    {
        try {
            $template = EmailTemplate::findOrFail($id);
            $template->delete();

            return $this->sendSuccessResponse("Modèle supprimé avec succès");
        } catch (Exception $e) {
            return $this->sendErrorResponse($e);
        }
    }

    /**
     * Définir un modèle comme défaut
     */
    public function setDefault(int $id): \Illuminate\Http\JsonResponse
    {
        try {
            $template = EmailTemplate::findOrFail($id);
            $template->setAsDefault();

            return $this->sendSuccessResponse("Modèle défini comme défaut", $template);
        } catch (Exception $e) {
            return $this->sendErrorResponse($e);
        }
    }

    /**
     * Incrémenter le compteur d'utilisation
     */
    public function incrementUsage(int $id): \Illuminate\Http\JsonResponse
    {
        try {
            $template = EmailTemplate::findOrFail($id);
            $template->incrementUsage();

            return $this->sendSuccessResponse("Compteur d'utilisation mis à jour", $template);
        } catch (Exception $e) {
            return $this->sendErrorResponse($e);
        }
    }
}

