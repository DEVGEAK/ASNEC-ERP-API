<?php
namespace Asnec\Communication\App\Services\Providers\Interfaces;
interface TemplateServiceInterface
{
    /**
     * Rendre un template avec des variables
     *
     * @param string $templateCode Code du template depuis config
     * @param array $variables Variables à remplacer
     * @return string Message rendu
     */
    public function render(string $templateCode, array $variables = []): string;

    /**
     * Valider qu'un template existe
     *
     * @param string $templateCode Code du template
     * @return bool True si le template existe
     */
    public function exists(string $templateCode): bool;

    /**
     * Valider les variables requises pour un template
     *
     * @param string $templateCode Code du template
     * @param array $variables Variables fournies
     * @return array Variables manquantes (vide si tout est OK)
     */
    public function validateVariables(string $templateCode, array $variables): array;

    /**
     * Extraire les variables d'un template
     *
     * @param string $templateCode Code du template
     * @return array Liste des variables trouvées dans le template
     */
    public function extractVariables(string $templateCode): array;

    /**
     * Obtenir tous les templates disponibles
     *
     * @param string|null $category Filtrer par catégorie (optionnel)
     * @return array Liste des templates avec leurs infos
     */
    public function getAvailableTemplates(string $category = null): array;

    /**
     * Prévisualiser un template avec des variables d'exemple
     *
     * @param string $templateCode Code du template
     * @param array $sampleVariables Variables d'exemple (optionnel)
     * @return string Aperçu du template rendu
     */
    public function preview(string $templateCode, array $sampleVariables = []): string;

    /**
     * Vérifier la longueur d'un message rendu (pour SMS)
     *
     * @param string $templateCode Code du template
     * @param array $variables Variables à utiliser
     * @param int $maxLength Longueur maximale autorisée
     * @return array Infos sur la longueur (valid, length, max_length)
     */
    public function checkLength(string $templateCode, array $variables, int $maxLength = 160): array;

    /**
     * Obtenir les catégories de templates disponibles
     *
     * @return array Liste des catégories
     */
    public function getCategories(): array;

    /**
     * Rechercher des templates
     *
     * @param string $search Terme de recherche
     * @param array $filters Filtres (category, channel, etc.)
     * @return array Templates correspondants
     */
    public function search(string $search, array $filters = []): array;
}
