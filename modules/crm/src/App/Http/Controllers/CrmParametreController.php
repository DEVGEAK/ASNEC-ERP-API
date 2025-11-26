<?php

namespace Asnec\Crm\App\Http\Controllers;

use App\Http\Controllers\ApiResponse;
use Asnec\Crm\App\Models\CrmParametre;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Facades\Log;
use Exception;

class CrmParametreController extends ApiResponse
{
    /**
     * Récupérer la configuration active
     */
    public function getActive(): \Illuminate\Http\JsonResponse
    {
        try {
            $config = CrmParametre::getActive();

            if (!$config) {
                // Retourner une configuration par défaut si aucune n'existe
                return $this->sendSuccessResponse("Paramètres CRM", [
                    'id' => null,
                    'lead_interet_eleve_couleur' => '#10b981',
                    'lead_interet_moyen_couleur' => '#f97316',
                    'lead_interet_faible_couleur' => '#3b82f6',
                    'opportunite_priorite_critique_couleur' => '#ef4444',
                    'opportunite_priorite_haute_couleur' => '#f97316',
                    'opportunite_priorite_moyenne_couleur' => '#3b82f6',
                    'opportunite_priorite_basse_couleur' => '#6b7280',
                    'is_active' => true,
                ]);
            }

            return $this->sendSuccessResponse("Paramètres CRM", $config);
        } catch (Exception $e) {
            return $this->sendErrorResponse($e);
        }
    }

    /**
     * Récupérer toutes les configurations
     */
    public function index(): \Illuminate\Http\JsonResponse
    {
        try {
            $configs = CrmParametre::orderBy('is_active', 'desc')
                ->orderBy('created_at', 'desc')
                ->get();

            return $this->sendSuccessResponse("Liste des paramètres CRM", $configs);
        } catch (Exception $e) {
            return $this->sendErrorResponse($e);
        }
    }

    /**
     * Créer une nouvelle configuration
     */
    public function store(Request $request): \Illuminate\Http\JsonResponse
    {
        try {
            $validator = Validator::make($request->all(), [
                'lead_interet_eleve_couleur' => 'nullable|string|regex:/^#[0-9A-Fa-f]{6}$/i',
                'lead_interet_moyen_couleur' => 'nullable|string|regex:/^#[0-9A-Fa-f]{6}$/i',
                'lead_interet_faible_couleur' => 'nullable|string|regex:/^#[0-9A-Fa-f]{6}$/i',
                'opportunite_priorite_critique_couleur' => 'nullable|string|regex:/^#[0-9A-Fa-f]{6}$/i',
                'opportunite_priorite_haute_couleur' => 'nullable|string|regex:/^#[0-9A-Fa-f]{6}$/i',
                'opportunite_priorite_moyenne_couleur' => 'nullable|string|regex:/^#[0-9A-Fa-f]{6}$/i',
                'opportunite_priorite_basse_couleur' => 'nullable|string|regex:/^#[0-9A-Fa-f]{6}$/i',
                'is_active' => 'nullable|boolean',
            ]);

            if ($validator->fails()) {
                return $this->sendErrorResponse('Validation échouée', $validator->errors(), 422);
            }

            $data = $validator->validated();
            $data['created_by'] = auth()->id();

            // Si cette configuration est active, désactiver les autres
            if ($data['is_active'] ?? false) {
                CrmParametre::where('id', '!=', 0)->update(['is_active' => false]);
            }

            $config = CrmParametre::create($data);

            return $this->sendSuccessResponse("Paramètres créés avec succès", $config, 201);
        } catch (Exception $e) {
            Log::error('Erreur lors de la création des paramètres CRM: ' . $e->getMessage());
            return $this->sendErrorResponse($e);
        }
    }

    /**
     * Mettre à jour une configuration
     */
    public function update(Request $request, int $id): \Illuminate\Http\JsonResponse
    {
        try {
            $config = CrmParametre::findOrFail($id);

            $validator = Validator::make($request->all(), [
                'lead_interet_eleve_couleur' => 'nullable|string|regex:/^#[0-9A-Fa-f]{6}$/i',
                'lead_interet_moyen_couleur' => 'nullable|string|regex:/^#[0-9A-Fa-f]{6}$/i',
                'lead_interet_faible_couleur' => 'nullable|string|regex:/^#[0-9A-Fa-f]{6}$/i',
                'opportunite_priorite_critique_couleur' => 'nullable|string|regex:/^#[0-9A-Fa-f]{6}$/i',
                'opportunite_priorite_haute_couleur' => 'nullable|string|regex:/^#[0-9A-Fa-f]{6}$/i',
                'opportunite_priorite_moyenne_couleur' => 'nullable|string|regex:/^#[0-9A-Fa-f]{6}$/i',
                'opportunite_priorite_basse_couleur' => 'nullable|string|regex:/^#[0-9A-Fa-f]{6}$/i',
                'is_active' => 'nullable|boolean',
            ]);

            if ($validator->fails()) {
                return $this->sendErrorResponse('Validation échouée', $validator->errors(), 422);
            }

            $data = $validator->validated();
            $data['updated_by'] = auth()->id();

            // Si cette configuration devient active, désactiver les autres
            if (isset($data['is_active']) && $data['is_active']) {
                CrmParametre::where('id', '!=', $id)->update(['is_active' => false]);
            }

            $config->update($data);

            return $this->sendSuccessResponse("Paramètres mis à jour avec succès", $config);
        } catch (Exception $e) {
            Log::error('Erreur lors de la mise à jour des paramètres CRM: ' . $e->getMessage());
            return $this->sendErrorResponse($e);
        }
    }

    /**
     * Supprimer une configuration
     */
    public function destroy(int $id): \Illuminate\Http\JsonResponse
    {
        try {
            $config = CrmParametre::findOrFail($id);
            $config->delete();

            return $this->sendSuccessResponse("Paramètres supprimés avec succès");
        } catch (Exception $e) {
            return $this->sendErrorResponse($e);
        }
    }

    /**
     * Récupérer les couleurs pour les leads
     */
    public function getLeadColors(): \Illuminate\Http\JsonResponse
    {
        try {
            $config = CrmParametre::getActive();

            if (!$config) {
                return $this->sendSuccessResponse("Couleurs leads", [
                    'ELEVE' => '#10b981',
                    'MOYEN' => '#f97316',
                    'FAIBLE' => '#3b82f6',
                ]);
            }

            return $this->sendSuccessResponse("Couleurs leads", $config->getLeadColors());
        } catch (Exception $e) {
            return $this->sendErrorResponse($e);
        }
    }

    /**
     * Récupérer les couleurs pour les opportunités
     */
    public function getOpportuniteColors(): \Illuminate\Http\JsonResponse
    {
        try {
            $config = CrmParametre::getActive();

            if (!$config) {
                return $this->sendSuccessResponse("Couleurs opportunités", [
                    'Critique' => '#ef4444',
                    'Haute' => '#f97316',
                    'Moyenne' => '#3b82f6',
                    'Basse' => '#6b7280',
                ]);
            }

            return $this->sendSuccessResponse("Couleurs opportunités", $config->getOpportuniteColors());
        } catch (Exception $e) {
            return $this->sendErrorResponse($e);
        }
    }
}
