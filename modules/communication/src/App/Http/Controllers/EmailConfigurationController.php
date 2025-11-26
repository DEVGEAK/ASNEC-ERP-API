<?php

namespace Asnec\Communication\App\Http\Controllers;

use App\Http\Controllers\ApiResponse;
use Asnec\Communication\App\Models\EmailConfiguration;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Facades\Log;
use Exception;

class EmailConfigurationController extends ApiResponse
{
    /**
     * Récupérer la configuration active
     */
    public function getActive(): \Illuminate\Http\JsonResponse
    {
        try {
            $config = EmailConfiguration::getActive();
            
            if (!$config) {
                // Retourner une configuration par défaut si aucune n'existe
                return $this->sendSuccessResponse("Configuration email", [
                    'id' => null,
                    'logo_url' => null,
                    'logo_alt' => 'Logo',
                    'header_content' => null,
                    'header_background_color' => '#7F1D1D',
                    'header_text_color' => '#FFFFFF',
                    'footer_content' => null,
                    'footer_background_color' => '#F3F4F6',
                    'footer_text_color' => '#6B7280',
                    'company_name' => 'ASNEC',
                    'company_address' => null,
                    'company_phone' => null,
                    'company_email' => null,
                    'company_website' => null,
                    'social_facebook' => null,
                    'social_facebook_logo_url' => null,
                    'social_twitter' => null,
                    'social_twitter_logo_url' => null,
                    'social_linkedin' => null,
                    'social_linkedin_logo_url' => null,
                    'social_instagram' => null,
                    'social_instagram_logo_url' => null,
                    'social_youtube' => null,
                    'social_youtube_logo_url' => null,
                    'footer_content_rich' => null,
                    'page_width_type' => 'centered',
                    'page_width' => 600,
                    'header_height' => null,
                    'header_padding_top' => 30,
                    'header_padding_bottom' => 30,
                    'header_padding_left' => 30,
                    'header_padding_right' => 30,
                    'footer_height' => null,
                    'footer_padding_top' => 30,
                    'footer_padding_bottom' => 30,
                    'footer_padding_left' => 30,
                    'footer_padding_right' => 30,
                    'content_text_align' => 'left',
                    'content_padding_top' => 30,
                    'content_padding_bottom' => 30,
                    'content_padding_left' => 30,
                    'content_padding_right' => 30,
                    'is_active' => true,
                ]);
            }

            return $this->sendSuccessResponse("Configuration email", $config);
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
            $configs = EmailConfiguration::orderBy('is_active', 'desc')
                ->orderBy('created_at', 'desc')
                ->get();

            return $this->sendSuccessResponse("Liste des configurations email", $configs);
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
                'logo_url' => 'nullable|url|max:255',
                'logo_alt' => 'nullable|string|max:255',
                'header_content' => 'nullable|string',
                'header_background_color' => 'nullable|string|regex:/^#[0-9A-Fa-f]{6}$/',
                'header_text_color' => 'nullable|string|regex:/^#[0-9A-Fa-f]{6}$/',
                'footer_content' => 'nullable|string',
                'footer_background_color' => 'nullable|string|regex:/^#[0-9A-Fa-f]{6}$/',
                'footer_text_color' => 'nullable|string|regex:/^#[0-9A-Fa-f]{6}$/',
                'company_name' => 'nullable|string|max:255',
                'company_address' => 'nullable|string|max:500',
                'company_phone' => 'nullable|string|max:50',
                'company_email' => 'nullable|email|max:255',
                'company_website' => 'nullable|url|max:255',
                'social_facebook' => 'nullable|url|max:255',
                'social_facebook_logo_url' => 'nullable|url|max:255',
                'social_twitter' => 'nullable|url|max:255',
                'social_twitter_logo_url' => 'nullable|url|max:255',
                'social_linkedin' => 'nullable|url|max:255',
                'social_linkedin_logo_url' => 'nullable|url|max:255',
                'social_instagram' => 'nullable|url|max:255',
                'social_instagram_logo_url' => 'nullable|url|max:255',
                'social_youtube' => 'nullable|url|max:255',
                'social_youtube_logo_url' => 'nullable|url|max:255',
                'footer_content' => 'nullable|string',
                'footer_content_rich' => 'nullable|string',
                'page_width_type' => 'nullable|in:centered,full_width,custom',
                'page_width' => 'nullable|integer|min:300|max:1200',
                'header_height' => 'nullable|integer|min:0',
                'header_padding_top' => 'nullable|integer|min:0',
                'header_padding_bottom' => 'nullable|integer|min:0',
                'header_padding_left' => 'nullable|integer|min:0',
                'header_padding_right' => 'nullable|integer|min:0',
                'footer_height' => 'nullable|integer|min:0',
                'footer_padding_top' => 'nullable|integer|min:0',
                'footer_padding_bottom' => 'nullable|integer|min:0',
                'footer_padding_left' => 'nullable|integer|min:0',
                'footer_padding_right' => 'nullable|integer|min:0',
                'content_text_align' => 'nullable|in:left,center,right,justify',
                'content_padding_top' => 'nullable|integer|min:0',
                'content_padding_bottom' => 'nullable|integer|min:0',
                'content_padding_left' => 'nullable|integer|min:0',
                'content_padding_right' => 'nullable|integer|min:0',
                'is_active' => 'nullable|boolean',
                'proposition_email_subject' => 'nullable|string|max:500',
                'proposition_email_body' => 'nullable|string',
                'proposition_table_header_bg_color' => 'nullable|string|regex:/^#[0-9A-Fa-f]{6}$/i',
                'proposition_table_footer_bg_color' => 'nullable|string|regex:/^#[0-9A-Fa-f]{6}$/i',
            ]);

            if ($validator->fails()) {
                return $this->sendErrorResponse('Validation échouée', $validator->errors(), 422);
            }

            $data = $validator->validated();
            $data['created_by'] = auth()->id();

            // Si cette configuration est active, désactiver les autres
            if ($data['is_active'] ?? false) {
                EmailConfiguration::where('id', '!=', 0)->update(['is_active' => false]);
            }

            $config = EmailConfiguration::create($data);

            return $this->sendSuccessResponse("Configuration créée avec succès", $config, 201);
        } catch (Exception $e) {
            Log::error('Erreur lors de la création de la configuration email: ' . $e->getMessage());
            return $this->sendErrorResponse($e);
        }
    }

    /**
     * Mettre à jour une configuration
     */
    public function update(Request $request, int $id): \Illuminate\Http\JsonResponse
    {
        try {
            $config = EmailConfiguration::findOrFail($id);

            $validator = Validator::make($request->all(), [
                'logo_url' => 'nullable|url|max:255',
                'logo_alt' => 'nullable|string|max:255',
                'header_content' => 'nullable|string',
                'header_background_color' => 'nullable|string|regex:/^#[0-9A-Fa-f]{6}$/',
                'header_text_color' => 'nullable|string|regex:/^#[0-9A-Fa-f]{6}$/',
                'footer_content' => 'nullable|string',
                'footer_background_color' => 'nullable|string|regex:/^#[0-9A-Fa-f]{6}$/',
                'footer_text_color' => 'nullable|string|regex:/^#[0-9A-Fa-f]{6}$/',
                'company_name' => 'nullable|string|max:255',
                'company_address' => 'nullable|string|max:500',
                'company_phone' => 'nullable|string|max:50',
                'company_email' => 'nullable|email|max:255',
                'company_website' => 'nullable|url|max:255',
                'social_facebook' => 'nullable|url|max:255',
                'social_facebook_logo_url' => 'nullable|url|max:255',
                'social_twitter' => 'nullable|url|max:255',
                'social_twitter_logo_url' => 'nullable|url|max:255',
                'social_linkedin' => 'nullable|url|max:255',
                'social_linkedin_logo_url' => 'nullable|url|max:255',
                'social_instagram' => 'nullable|url|max:255',
                'social_instagram_logo_url' => 'nullable|url|max:255',
                'social_youtube' => 'nullable|url|max:255',
                'social_youtube_logo_url' => 'nullable|url|max:255',
                'footer_content' => 'nullable|string',
                'footer_content_rich' => 'nullable|string',
                'page_width_type' => 'nullable|in:centered,full_width,custom',
                'page_width' => 'nullable|integer|min:300|max:1200',
                'header_height' => 'nullable|integer|min:0',
                'header_padding_top' => 'nullable|integer|min:0',
                'header_padding_bottom' => 'nullable|integer|min:0',
                'header_padding_left' => 'nullable|integer|min:0',
                'header_padding_right' => 'nullable|integer|min:0',
                'footer_height' => 'nullable|integer|min:0',
                'footer_padding_top' => 'nullable|integer|min:0',
                'footer_padding_bottom' => 'nullable|integer|min:0',
                'footer_padding_left' => 'nullable|integer|min:0',
                'footer_padding_right' => 'nullable|integer|min:0',
                'content_text_align' => 'nullable|in:left,center,right,justify',
                'content_padding_top' => 'nullable|integer|min:0',
                'content_padding_bottom' => 'nullable|integer|min:0',
                'content_padding_left' => 'nullable|integer|min:0',
                'content_padding_right' => 'nullable|integer|min:0',
                'is_active' => 'nullable|boolean',
                'proposition_email_subject' => 'nullable|string|max:500',
                'proposition_email_body' => 'nullable|string',
                'proposition_table_header_bg_color' => 'nullable|string|regex:/^#[0-9A-Fa-f]{6}$/i',
                'proposition_table_footer_bg_color' => 'nullable|string|regex:/^#[0-9A-Fa-f]{6}$/i',
            ]);

            if ($validator->fails()) {
                return $this->sendErrorResponse('Validation échouée', $validator->errors(), 422);
            }

            $data = $validator->validated();
            $data['updated_by'] = auth()->id();

            // Si cette configuration devient active, désactiver les autres
            if (isset($data['is_active']) && $data['is_active']) {
                EmailConfiguration::where('id', '!=', $id)->update(['is_active' => false]);
            }

            $config->update($data);

            return $this->sendSuccessResponse("Configuration mise à jour avec succès", $config);
        } catch (Exception $e) {
            Log::error('Erreur lors de la mise à jour de la configuration email: ' . $e->getMessage());
            return $this->sendErrorResponse($e);
        }
    }

    /**
     * Supprimer une configuration
     */
    public function destroy(int $id): \Illuminate\Http\JsonResponse
    {
        try {
            $config = EmailConfiguration::findOrFail($id);
            $config->delete();

            return $this->sendSuccessResponse("Configuration supprimée avec succès");
        } catch (Exception $e) {
            return $this->sendErrorResponse($e);
        }
    }
}

