<?php

namespace Asnec\Communication\App\Services;

use Asnec\Communication\App\Services\Providers\Interfaces\TemplateServiceInterface;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Cache;
use Exception;

class TemplateService {
    protected array $templates;
    protected array $globalVariables;
    protected array $config;
    protected string $cachePrefix = 'communication_templates:';

    public function __construct()
    {
        // FIX: Utiliser la bonne configuration
        $this->templates = config('communication.templates', []);
        $this->globalVariables = config('communication.variables_globales', []);
        $this->config = config('communication.template_config', [
            'validation_variables' => true,
            'troncature_auto' => true,
            'max_length_sms' => 160,
            'prefixe_variable' => ':',
            'cache_enabled' => false,
            'cache_ttl' => 3600
        ]);
    }

    /*
    |--------------------------------------------------------------------------
    | Méthodes principales de rendu
    |--------------------------------------------------------------------------
    */

    /**
     * Rendre un template avec des variables
     */
    public function render(string $templateCode, array $variables = []): string
    {
        try {
            // Vérifier que le template existe
            if (!$this->exists($templateCode)) {
                throw new Exception("Template '{$templateCode}' introuvable");
            }

            // Cache key pour le rendu
            $cacheKey = $this->getCacheKey($templateCode, $variables);

            // Vérifier le cache si activé
            if ($this->isCacheEnabled()) {
                $cached = Cache::get($cacheKey);
                if ($cached !== null) {
                    Log::debug("Template {$templateCode} récupéré du cache");
                    return $cached;
                }
            }

            // Récupérer le template
            $template = $this->templates[$templateCode];

            // Merger avec les variables globales
            $allVariables = array_merge($this->getGlobalVariableValues(), $variables);

            // Valider les variables si activé
            if ($this->config['validation_variables'] ?? true) {
                $missing = $this->validateVariables($templateCode, $allVariables);
                if (!empty($missing)) {
                    Log::warning("Variables manquantes pour template {$templateCode}", [
                        'missing' => $missing,
                        'provided' => array_keys($variables),
                        'template' => $templateCode
                    ]);
                }
            }

            // Rendu du template
            $rendered = $this->renderTemplate($template, $allVariables);

            // Troncature auto si activée et pour SMS
            if ($this->config['troncature_auto'] ?? true) {
                $rendered = $this->handleAutoTruncation($rendered, $templateCode);
            }

            // Mise en cache du résultat
            if ($this->isCacheEnabled()) {
                Cache::put($cacheKey, $rendered, $this->getCacheTtl());
            }

            Log::info("Template {$templateCode} rendu avec succès", [
                'template_code' => $templateCode,
                'variables_count' => count($variables),
                'rendered_length' => strlen($rendered),
                'was_cached' => false
            ]);

            return $rendered;

        } catch (Exception $e) {
            Log::error("Erreur rendu template {$templateCode}", [
                'error' => $e->getMessage(),
                'template_code' => $templateCode,
                'variables' => array_keys($variables),
                'available_templates' => array_keys($this->templates),
                'file' => $e->getFile(),
                'line' => $e->getLine()
            ]);

            throw new Exception("Erreur rendu template '{$templateCode}': " . $e->getMessage());
        }
    }

    /**
     * Valider qu'un template existe
     */
    public function exists(string $templateCode): bool
    {
        return isset($this->templates[$templateCode]);
    }

    /**
     * Obtenir tous les templates disponibles
     */
    public function getAvailableTemplates(): array
    {
        return array_keys($this->templates);
    }

    /**
     * Valider les variables requises pour un template
     */
    public function validateVariables(string $templateCode, array $variables): array
    {
        if (!$this->exists($templateCode)) {
            throw new Exception("Template '{$templateCode}' introuvable");
        }

        $requiredVariables = $this->extractVariables($templateCode);
        $providedVariables = array_keys($variables);

        return array_diff($requiredVariables, $providedVariables);
    }

    /**
     * Extraire les variables d'un template
     */
    public function extractVariables(string $templateCode): array
    {
        if (!$this->exists($templateCode)) {
            return [];
        }

        $template = $this->templates[$templateCode];
        $prefix = $this->config['prefixe_variable'] ?? ':';

        // Rechercher toutes les variables avec le préfixe
        preg_match_all('/' . preg_quote($prefix) . '([a-zA-Z_][a-zA-Z0-9_]*)/', $template, $matches);

        return array_unique($matches[1] ?? []);
    }

    /*
    |--------------------------------------------------------------------------
    | Méthodes de rendu
    |--------------------------------------------------------------------------
    */

    /**
     * Effectuer le rendu du template avec les variables
     */
    private function renderTemplate(string $template, array $variables): string
    {
        $prefix = $this->config['prefixe_variable'] ?? ':';
        $rendered = $template;

        foreach ($variables as $key => $value) {
            $placeholder = $prefix . $key;
            $rendered = str_replace($placeholder, (string) $value, $rendered);
        }

        return $rendered;
    }

    /**
     * Gérer la troncature automatique
     */
    private function handleAutoTruncation(string $message, string $templateCode): string
    {
        $maxLength = $this->config['max_length_sms'] ?? 160;

        if (strlen($message) <= $maxLength) {
            return $message;
        }

        $truncated = substr($message, 0, $maxLength - 3) . '...';

        Log::warning("Template tronqué automatiquement", [
            'template_code' => $templateCode,
            'original_length' => strlen($message),
            'truncated_length' => strlen($truncated),
            'max_length' => $maxLength
        ]);

        return $truncated;
    }

    /*
    |--------------------------------------------------------------------------
    | Méthodes de cache
    |--------------------------------------------------------------------------
    */

    /**
     * Générer une clé de cache
     */
    private function getCacheKey(string $templateCode, array $variables): string
    {
        $variablesHash = md5(serialize($variables));
        return $this->cachePrefix . $templateCode . ':' . $variablesHash;
    }

    /**
     * Vérifier si le cache est activé
     */
    private function isCacheEnabled(): bool
    {
        return $this->config['cache_enabled'] ?? false;
    }

    /**
     * Obtenir le TTL du cache
     */
    private function getCacheTtl(): int
    {
        return $this->config['cache_ttl'] ?? 3600;
    }

    /*
    |--------------------------------------------------------------------------
    | Variables globales
    |--------------------------------------------------------------------------
    */

    /**
     * Obtenir les valeurs des variables globales
     */
    private function getGlobalVariableValues(): array
    {
        $globalVars = [];

        foreach ($this->globalVariables as $key => $config) {
            if (isset($config['value'])) {
                $globalVars[$key] = $config['value'];
            } elseif (isset($config['callback'])) {
                $globalVars[$key] = call_user_func($config['callback']);
            }
        }

        return $globalVars;
    }

    /*
    |--------------------------------------------------------------------------
    | Méthodes de debug et informations
    |--------------------------------------------------------------------------
    */

    /**
     * Obtenir des informations de debug
     */
    public function getDebugInfo(): array
    {
        return [
            'templates_count' => count($this->templates),
            'available_templates' => array_keys($this->templates),
            'global_variables' => array_keys($this->globalVariables),
            'config' => $this->config,
            'cache_enabled' => $this->isCacheEnabled()
        ];
    }
}
