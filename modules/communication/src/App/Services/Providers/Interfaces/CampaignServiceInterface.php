<?php
namespace Asnec\Communication\App\Services\Providers\Interfaces;
interface CampaignServiceInterface
{
    /**
     * Créer une nouvelle campagne
     *
     * @param array $data Données de la campagne
     * @return array Résultat avec success, data (campaign), error
     */
    public function create(array $data): array;

    /**
     * Démarrer une campagne
     *
     * @param int $campaignId ID de la campagne
     * @return array Résultat avec success, data, error
     */
    public function start(int $campaignId): array;

    /**
     * Mettre en pause une campagne
     *
     * @param int $campaignId ID de la campagne
     * @return array Résultat avec success, data, error
     */
    public function pause(int $campaignId): array;

    /**
     * Reprendre une campagne en pause
     *
     * @param int $campaignId ID de la campagne
     * @return array Résultat avec success, data, error
     */
    public function resume(int $campaignId): array;

    /**
     * Arrêter définitivement une campagne
     *
     * @param int $campaignId ID de la campagne
     * @return array Résultat avec success, data, error
     */
    public function stop(int $campaignId): array;

    /**
     * Approuver une campagne
     *
     * @param int $campaignId ID de la campagne
     * @param int $approverId ID de l'approbateur
     * @param string|null $notes Notes d'approbation
     * @return array Résultat avec success, data, error
     */
    public function approve(int $campaignId, int $approverId, string $notes = null): array;

    /**
     * Obtenir la progression d'une campagne
     *
     * @param int $campaignId ID de la campagne
     * @return array Progression avec success, data (percentage, sent, failed, etc.), error
     */
    public function getProgress(int $campaignId): array;

    /**
     * Obtenir les statistiques d'une campagne
     *
     * @param int $campaignId ID de la campagne
     * @return array Statistiques détaillées
     */
    public function getStatistics(int $campaignId): array;

    /**
     * Obtenir les campagnes en attente d'approbation
     *
     * @param array $filters Filtres optionnels
     * @return array Campagnes avec success, data, error
     */
    public function getPendingApproval(array $filters = []): array;

    /**
     * Obtenir les campagnes actives
     *
     * @param array $filters Filtres optionnels
     * @return array Campagnes avec success, data, error
     */
    public function getActiveCampaigns(array $filters = []): array;

    /**
     * Calculer le coût estimé d'une campagne
     *
     * @param string $channel Canal de communication (sms, email)
     * @param int $recipientCount Nombre de destinataires
     * @param array $options Options supplémentaires
     * @return array Coût estimé avec success, data (cost, breakdown), error
     */
    public function estimateCost(string $channel, int $recipientCount, array $options = []): array;

    /**
     * Dupliquer une campagne existante
     *
     * @param int $campaignId ID de la campagne à dupliquer
     * @param array $changes Modifications à apporter
     * @return array Nouvelle campagne avec success, data, error
     */
    public function duplicate(int $campaignId, array $changes = []): array;
}
