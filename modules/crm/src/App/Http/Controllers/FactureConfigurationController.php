<?php

namespace Asnec\Crm\App\Http\Controllers;

use App\Http\Controllers\ApiResponse;
use Asnec\Crm\App\Models\FactureConfiguration;
use Asnec\Crm\App\Http\Requests\StoreFactureConfigurationRequest;
use Asnec\Crm\App\Http\Requests\UpdateFactureConfigurationRequest;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Storage;
use Exception;

class FactureConfigurationController extends ApiResponse
{
    /**
     * Récupérer la configuration active
     */
    public function getActive(): \Illuminate\Http\JsonResponse
    {
        try {
            $config = FactureConfiguration::getActive();
            
            if (!$config) {
                // Retourner une configuration par défaut si aucune n'existe
                return $this->sendSuccessResponse("Configuration facture", [
                    'id' => null,
                    'entreprise_id' => null,
                    'logo_url' => null,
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
                    'name' => null,
                    'is_active' => true,
                    'is_default' => false,
                ]);
            }

            return $this->sendSuccessResponse("Configuration facture", $config);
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
            $configs = FactureConfiguration::with('entreprise')
                ->orderBy('is_active', 'desc')
                ->orderBy('is_default', 'desc')
                ->orderBy('created_at', 'desc')
                ->get();

            return $this->sendSuccessResponse("Liste des configurations facture", $configs);
        } catch (Exception $e) {
            return $this->sendErrorResponse($e);
        }
    }

    /**
     * Récupérer une configuration par son ID
     */
    public function show(int $id): \Illuminate\Http\JsonResponse
    {
        try {
            $config = FactureConfiguration::with('entreprise')->findOrFail($id);
            return $this->sendSuccessResponse("Configuration facture", $config);
        } catch (Exception $e) {
            return $this->sendErrorResponse($e);
        }
    }

    /**
     * Créer une nouvelle configuration
     */
    public function store(StoreFactureConfigurationRequest $request): \Illuminate\Http\JsonResponse
    {
        try {
            // Vérifier le fichier AVANT la validation pour s'assurer qu'il est bien reçu
            $hasLogoFile = $request->hasFile('logo');
            $logoFile = $hasLogoFile ? $request->file('logo') : null;

            // Debug: Vérifier si le fichier est présent
            Log::info('FactureConfiguration Store - Vérification du fichier logo', [
                'has_file' => $hasLogoFile,
                'all_files' => $request->allFiles(),
                'input_keys' => array_keys($request->all()),
                'content_type' => $request->header('Content-Type'),
                'method' => $request->method()
            ]);

            $data = $request->validated();
            $data['created_by'] = auth()->id();

            // Gérer l'upload du logo si présent (utiliser la variable capturée avant validation)
            if ($hasLogoFile && $logoFile && $logoFile->isValid()) {
                Log::info('FactureConfiguration Store - Fichier logo détecté', [
                    'name' => $logoFile->getClientOriginalName(),
                    'size' => $logoFile->getSize(),
                    'mime' => $logoFile->getMimeType(),
                    'is_valid' => $logoFile->isValid(),
                    'error' => $logoFile->getError()
                ]);
                
                // Stocker le fichier
                $logoPath = $logoFile->store('logos/facture-config', 'public');
                
                // Générer l'URL complète du logo en utilisant la requête pour obtenir l'URL de base
                $scheme = $request->getScheme();
                $host = $request->getHost();
                $port = $request->getPort();
                
                // Construire l'URL de base avec le port si nécessaire
                $baseUrl = $scheme . '://' . $host;
                if ($port && $port != 80 && $port != 443) {
                    $baseUrl .= ':' . $port;
                }
                
                $data['logo_url'] = $baseUrl . '/storage/' . $logoPath;
                
                Log::info('FactureConfiguration Store - Logo uploadé avec succès', [
                    'path' => $logoPath,
                    'base_url' => $baseUrl,
                    'url' => $data['logo_url'],
                    'request_url' => $request->url(),
                    'request_scheme' => $request->getScheme(),
                    'request_host' => $request->getHost(),
                    'request_port' => $request->getPort()
                ]);
            } else {
                Log::info('FactureConfiguration Store - Aucun fichier logo détecté ou fichier invalide', [
                    'has_file' => $hasLogoFile,
                    'logo_file' => $logoFile ? 'exists' : 'null',
                    'is_valid' => $logoFile ? $logoFile->isValid() : false
                ]);
            }

            // Si cette configuration est active, désactiver les autres
            if ($data['is_active'] ?? false) {
                FactureConfiguration::where('id', '!=', 0)->update(['is_active' => false]);
            }

            // Si cette configuration est par défaut, désactiver les autres
            if ($data['is_default'] ?? false) {
                FactureConfiguration::where('id', '!=', 0)->update(['is_default' => false]);
            }

            $config = FactureConfiguration::create($data);

            // Rafraîchir le modèle pour obtenir les données à jour
            $config->refresh();

            return $this->sendSuccessResponse("Configuration créée avec succès", $config, 201);
        } catch (Exception $e) {
            Log::error('Erreur lors de la création de la configuration facture: ' . $e->getMessage());
            return $this->sendErrorResponse($e);
        }
    }

    /**
     * Mettre à jour une configuration
     */
    public function update(UpdateFactureConfigurationRequest $request, int $id): \Illuminate\Http\JsonResponse
    {
        try {
            $config = FactureConfiguration::findOrFail($id);

            // Debug: Vérifier la requête brute AVANT toute validation
            Log::info('FactureConfiguration Update - Requête brute', [
                'all_input' => $request->all(),
                'all_files' => $request->allFiles(),
                'has_file_logo' => $request->hasFile('logo'),
                'file_logo' => $request->file('logo') ? [
                    'name' => $request->file('logo')->getClientOriginalName(),
                    'size' => $request->file('logo')->getSize(),
                    'mime' => $request->file('logo')->getMimeType(),
                ] : null,
                'content_type' => $request->header('Content-Type'),
                'method' => $request->method(),
                '_method' => $request->input('_method')
            ]);

            // Vérifier le fichier AVANT la validation pour s'assurer qu'il est bien reçu
            $hasLogoFile = $request->hasFile('logo');
            $logoFile = $hasLogoFile ? $request->file('logo') : null;

            $data = $request->validated();
            $data['updated_by'] = auth()->id();

            // Gérer l'upload du logo si présent (utiliser la variable capturée avant validation)
            if ($hasLogoFile && $logoFile && $logoFile->isValid()) {
                Log::info('FactureConfiguration Update - Fichier logo détecté', [
                    'name' => $logoFile->getClientOriginalName(),
                    'size' => $logoFile->getSize(),
                    'mime' => $logoFile->getMimeType(),
                    'is_valid' => $logoFile->isValid(),
                    'error' => $logoFile->getError()
                ]);
                // Supprimer l'ancien logo s'il existe (si c'était un fichier uploadé)
                if ($config->logo_url && str_contains($config->logo_url, '/storage/logos/facture-config/')) {
                    $oldLogoPath = str_replace(Storage::disk('public')->url(''), '', $config->logo_url);
                    if (Storage::disk('public')->exists($oldLogoPath)) {
                        Storage::disk('public')->delete($oldLogoPath);
                    }
                }

                // Stocker le fichier
                $logoPath = $logoFile->store('logos/facture-config', 'public');
                
                // Générer l'URL complète du logo en utilisant la requête pour obtenir l'URL de base
                $scheme = $request->getScheme();
                $host = $request->getHost();
                $port = $request->getPort();
                
                // Construire l'URL de base avec le port si nécessaire
                $baseUrl = $scheme . '://' . $host;
                if ($port && $port != 80 && $port != 443) {
                    $baseUrl .= ':' . $port;
                }
                
                $data['logo_url'] = $baseUrl . '/storage/' . $logoPath;
                
                Log::info('FactureConfiguration Update - Logo uploadé avec succès', [
                    'path' => $logoPath,
                    'base_url' => $baseUrl,
                    'url' => $data['logo_url'],
                    'request_url' => $request->url(),
                    'request_scheme' => $request->getScheme(),
                    'request_host' => $request->getHost(),
                    'request_port' => $request->getPort()
                ]);
            } else {
                Log::info('FactureConfiguration Update - Aucun fichier logo détecté ou fichier invalide', [
                    'has_file' => $hasLogoFile,
                    'logo_file' => $logoFile ? 'exists' : 'null',
                    'is_valid' => $logoFile ? $logoFile->isValid() : false
                ]);
            }

            // Si cette configuration devient active, désactiver les autres
            if (isset($data['is_active']) && $data['is_active']) {
                FactureConfiguration::where('id', '!=', $id)->update(['is_active' => false]);
            }

            // Si cette configuration devient par défaut, désactiver les autres
            if (isset($data['is_default']) && $data['is_default']) {
                FactureConfiguration::where('id', '!=', $id)->update(['is_default' => false]);
            }

            $config->update($data);

            // Rafraîchir le modèle pour obtenir les données à jour
            $config->refresh();

            return $this->sendSuccessResponse("Configuration mise à jour avec succès", $config);
        } catch (Exception $e) {
            Log::error('Erreur lors de la mise à jour de la configuration facture: ' . $e->getMessage());
            return $this->sendErrorResponse($e);
        }
    }

    /**
     * Supprimer une configuration
     */
    public function destroy(int $id): \Illuminate\Http\JsonResponse
    {
        try {
            $config = FactureConfiguration::findOrFail($id);
            $config->delete();

            return $this->sendSuccessResponse("Configuration supprimée avec succès");
        } catch (Exception $e) {
            return $this->sendErrorResponse($e);
        }
    }
}

