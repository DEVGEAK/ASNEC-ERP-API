<?php

namespace Asnec\Comptabilite\App\Http\Controllers;

use App\Http\Controllers\ApiResponse;
use Asnec\Comptabilite\App\Models\ModeleFacture;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Facades\Log;
use Exception;

class ModeleFactureController extends ApiResponse
{
    /**
     * Récupérer le modèle actif
     */
    public function getActive(): \Illuminate\Http\JsonResponse
    {
        try {
            $modele = ModeleFacture::getActive();
            
            if (!$modele) {
                // Retourner un modèle par défaut si aucun n'existe
                return $this->sendSuccessResponse("Modèle de facture", [
                    'id' => null,
                    'nom' => 'Modèle par défaut',
                    'description' => null,
                    'logo_url' => null,
                    'logo_alt' => 'Logo',
                    'header_content' => null,
                    'header_background_color' => '#7F1D1D',
                    'header_text_color' => '#FFFFFF',
                    'header_height' => null,
                    'header_padding_top' => 20,
                    'header_padding_bottom' => 20,
                    'header_padding_left' => 30,
                    'header_padding_right' => 30,
                    'left_content_rich' => null,
                    'left_content_width' => 300,
                    'left_content_padding_top' => 0,
                    'left_content_padding_bottom' => 0,
                    'left_content_padding_left' => 0,
                    'left_content_padding_right' => 0,
                    'footer_content_rich' => null,
                    'footer_font_size' => 11,
                    'footer_text_color' => '#000000',
                    'footer_padding_top' => 20,
                    'footer_padding_bottom' => 20,
                    'footer_padding_left' => 20,
                    'footer_padding_right' => 20,
                    'content_width' => 800,
                    'content_padding_top' => 20,
                    'content_padding_bottom' => 20,
                    'content_padding_left' => 20,
                    'content_padding_right' => 20,
                    'table_header_bg_color' => '#7F1D1D',
                    'table_header_text_color' => '#FFFFFF',
                    'table_footer_bg_color' => '#F3F4F6',
                    'table_footer_text_color' => '#000000',
                    'company_name' => 'ASNEC',
                    'company_address' => null,
                    'company_phone' => null,
                    'company_email' => null,
                    'company_website' => null,
                    'company_siret' => null,
                    'company_tva' => null,
                    'is_active' => true,
                    'is_default' => true,
                ]);
            }

            return $this->sendSuccessResponse("Modèle de facture", $modele);
        } catch (Exception $e) {
            return $this->sendErrorResponse($e);
        }
    }

    /**
     * Récupérer tous les modèles
     */
    public function index(): \Illuminate\Http\JsonResponse
    {
        try {
            $modeles = ModeleFacture::orderBy('is_default', 'desc')
                ->orderBy('is_active', 'desc')
                ->orderBy('created_at', 'desc')
                ->get();

            return $this->sendSuccessResponse("Liste des modèles de facture", $modeles);
        } catch (Exception $e) {
            return $this->sendErrorResponse($e);
        }
    }

    /**
     * Afficher un modèle
     */
    public function show(int $id): \Illuminate\Http\JsonResponse
    {
        try {
            $modele = ModeleFacture::findOrFail($id);
            return $this->sendSuccessResponse("Modèle de facture", $modele);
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
                'nom' => 'required|string|max:255',
                'description' => 'nullable|string',
                'logo_url' => 'nullable|url|max:255',
                'logo_alt' => 'nullable|string|max:255',
                'header_content' => 'nullable|string',
                'header_background_color' => 'nullable|string|regex:/^#[0-9A-Fa-f]{6}$/',
                'header_text_color' => 'nullable|string|regex:/^#[0-9A-Fa-f]{6}$/',
                'header_height' => 'nullable|integer|min:0',
                'header_padding_top' => 'nullable|integer|min:0',
                'header_padding_bottom' => 'nullable|integer|min:0',
                'header_padding_left' => 'nullable|integer|min:0',
                'header_padding_right' => 'nullable|integer|min:0',
                'left_content_rich' => 'nullable|string',
                'left_content_width' => 'nullable|integer|min:0',
                'left_content_padding_top' => 'nullable|integer|min:0',
                'left_content_padding_bottom' => 'nullable|integer|min:0',
                'left_content_padding_left' => 'nullable|integer|min:0',
                'left_content_padding_right' => 'nullable|integer|min:0',
                'footer_content_rich' => 'nullable|string',
                'footer_font_size' => 'nullable|integer|min:8|max:24',
                'footer_text_color' => 'nullable|string|regex:/^#[0-9A-Fa-f]{6}$/',
                'footer_padding_top' => 'nullable|integer|min:0',
                'footer_padding_bottom' => 'nullable|integer|min:0',
                'footer_padding_left' => 'nullable|integer|min:0',
                'footer_padding_right' => 'nullable|integer|min:0',
                'content_width' => 'nullable|integer|min:300|max:1200',
                'content_padding_top' => 'nullable|integer|min:0',
                'content_padding_bottom' => 'nullable|integer|min:0',
                'content_padding_left' => 'nullable|integer|min:0',
                'content_padding_right' => 'nullable|integer|min:0',
                'table_header_bg_color' => 'nullable|string|regex:/^#[0-9A-Fa-f]{6}$/',
                'table_header_text_color' => 'nullable|string|regex:/^#[0-9A-Fa-f]{6}$/',
                'table_footer_bg_color' => 'nullable|string|regex:/^#[0-9A-Fa-f]{6}$/',
                'table_footer_text_color' => 'nullable|string|regex:/^#[0-9A-Fa-f]{6}$/',
                'company_name' => 'nullable|string|max:255',
                'company_address' => 'nullable|string|max:500',
                'company_phone' => 'nullable|string|max:50',
                'company_email' => 'nullable|email|max:255',
                'company_website' => 'nullable|url|max:255',
                'company_siret' => 'nullable|string|max:50',
                'company_tva' => 'nullable|string|max:50',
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
                ModeleFacture::where('id', '!=', 0)->update(['is_default' => false]);
            }

            $modele = ModeleFacture::create($data);

            return $this->sendSuccessResponse("Modèle créé avec succès", $modele, 201);
        } catch (Exception $e) {
            Log::error('Erreur lors de la création du modèle de facture: ' . $e->getMessage());
            return $this->sendErrorResponse($e);
        }
    }

    /**
     * Mettre à jour un modèle
     */
    public function update(Request $request, int $id): \Illuminate\Http\JsonResponse
    {
        try {
            $modele = ModeleFacture::findOrFail($id);

            $validator = Validator::make($request->all(), [
                'nom' => 'sometimes|required|string|max:255',
                'description' => 'nullable|string',
                'logo_url' => 'nullable|url|max:255',
                'logo_alt' => 'nullable|string|max:255',
                'header_content' => 'nullable|string',
                'header_background_color' => 'nullable|string|regex:/^#[0-9A-Fa-f]{6}$/',
                'header_text_color' => 'nullable|string|regex:/^#[0-9A-Fa-f]{6}$/',
                'header_height' => 'nullable|integer|min:0',
                'header_padding_top' => 'nullable|integer|min:0',
                'header_padding_bottom' => 'nullable|integer|min:0',
                'header_padding_left' => 'nullable|integer|min:0',
                'header_padding_right' => 'nullable|integer|min:0',
                'left_content_rich' => 'nullable|string',
                'left_content_width' => 'nullable|integer|min:0',
                'left_content_padding_top' => 'nullable|integer|min:0',
                'left_content_padding_bottom' => 'nullable|integer|min:0',
                'left_content_padding_left' => 'nullable|integer|min:0',
                'left_content_padding_right' => 'nullable|integer|min:0',
                'footer_content_rich' => 'nullable|string',
                'footer_font_size' => 'nullable|integer|min:8|max:24',
                'footer_text_color' => 'nullable|string|regex:/^#[0-9A-Fa-f]{6}$/',
                'footer_padding_top' => 'nullable|integer|min:0',
                'footer_padding_bottom' => 'nullable|integer|min:0',
                'footer_padding_left' => 'nullable|integer|min:0',
                'footer_padding_right' => 'nullable|integer|min:0',
                'content_width' => 'nullable|integer|min:300|max:1200',
                'content_padding_top' => 'nullable|integer|min:0',
                'content_padding_bottom' => 'nullable|integer|min:0',
                'content_padding_left' => 'nullable|integer|min:0',
                'content_padding_right' => 'nullable|integer|min:0',
                'table_header_bg_color' => 'nullable|string|regex:/^#[0-9A-Fa-f]{6}$/',
                'table_header_text_color' => 'nullable|string|regex:/^#[0-9A-Fa-f]{6}$/',
                'table_footer_bg_color' => 'nullable|string|regex:/^#[0-9A-Fa-f]{6}$/',
                'table_footer_text_color' => 'nullable|string|regex:/^#[0-9A-Fa-f]{6}$/',
                'company_name' => 'nullable|string|max:255',
                'company_address' => 'nullable|string|max:500',
                'company_phone' => 'nullable|string|max:50',
                'company_email' => 'nullable|email|max:255',
                'company_website' => 'nullable|url|max:255',
                'company_siret' => 'nullable|string|max:50',
                'company_tva' => 'nullable|string|max:50',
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
                ModeleFacture::where('id', '!=', $id)->update(['is_default' => false]);
            }

            $modele->update($data);

            return $this->sendSuccessResponse("Modèle mis à jour avec succès", $modele);
        } catch (Exception $e) {
            Log::error('Erreur lors de la mise à jour du modèle de facture: ' . $e->getMessage());
            return $this->sendErrorResponse($e);
        }
    }

    /**
     * Supprimer un modèle
     */
    public function destroy(int $id): \Illuminate\Http\JsonResponse
    {
        try {
            $modele = ModeleFacture::findOrFail($id);
            $modele->delete();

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
            $modele = ModeleFacture::findOrFail($id);
            $modele->setAsDefault();

            return $this->sendSuccessResponse("Modèle défini comme défaut avec succès", $modele);
        } catch (Exception $e) {
            return $this->sendErrorResponse($e);
        }
    }
}

