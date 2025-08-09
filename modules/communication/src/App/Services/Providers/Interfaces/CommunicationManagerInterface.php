<?php
namespace Asnec\Communication\App\Services\Providers\Interfaces;
interface CommunicationManagerInterface
{
    /**
     * Envoyer une communication simple
     *
     * @param string $channel Canal (sms, email)
     * @param string $recipient Destinataire (phone ou email)
     * @param string $message Message ou contenu
     * @param array $options Options supplémentaires
     * @return array Résultat avec success, data, error
     */
    public function send(string $channel, string $recipient, string $message, array $options = []): array;

    /**
     * Envoyer depuis un template
     *
     * @param string $channel Canal de communication (sms, email)
     * @param string $recipient Destinataire
     * @param string $templateCode Code du template depuis config
     * @param array $variables Variables pour rendre le template
     * @param array $options Options supplémentaires
     * @return array Résultat avec success, data, error
     */
    public function sendFromTemplate(string $channel, string $recipient, string $templateCode, array $variables = [], array $options = []): array;

    /**
     * Programmer une communication
     *
     * @param string $channel Canal de communication (sms, email)
     * @param string $recipient Destinataire
     * @param string $templateCode Code du template
     * @param array $variables Variables pour le template
     * @param \Carbon\Carbon $scheduledAt Date/heure d'envoi
     * @param array $options Options (priority, reference, etc.)
     * @return array Résultat avec success, data (schedule_id), error
     */
    public function schedule(string $channel, string $recipient, string $templateCode, array $variables, \Carbon\Carbon $scheduledAt, array $options = []): array;

    /**
     * Annuler une communication programmée
     *
     * @param int $scheduleId ID de la programmation
     * @return array Résultat avec success, data, error
     */
    public function cancelScheduled(int $scheduleId): array;

    /**
     * Créer une campagne
     *
     * @param string $name Nom de la campagne
     * @param string $channel Canal de communication (sms, email)
     * @param array $recipients Liste des destinataires
     * @param string $templateCode Code du template
     * @param array $variables Variables communes
     * @param array $options Options (requires_approval, scheduled_at, etc.)
     * @return array Résultat avec success, data (campaign_id), error
     */
    public function createCampaign(string $name, string $channel, array $recipients, string $templateCode, array $variables = [], array $options = []): array;

    /**
     * Obtenir les statistiques générales
     *
     * @param array $filters Filtres (period, channel, status, etc.)
     * @return array Statistiques avec success, data, error
     */
    public function getStatistics(array $filters = []): array;

    /**
     * Vérifier le statut d'une communication
     *
     * @param int $logId ID du log de communication
     * @return array Statut avec success, data, error
     */
    public function checkStatus(int $logId): array;

    /**
     * Obtenir les providers disponibles pour un canal
     *
     * @param string $channel Canal (sms, email)
     * @return array Liste des providers avec success, data, error
     */
    public function getAvailableProviders(string $channel): array;
}
