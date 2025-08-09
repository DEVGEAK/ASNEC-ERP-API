<?php
namespace Asnec\Communication\App\Services\Providers\Interfaces;
interface EmailProviderInterface
{
    /**
     * Envoyer un email simple
     *
     * @param string $email Adresse email destinataire
     * @param string $subject Sujet de l'email
     * @param string $message Contenu de l'email (HTML ou text)
     * @param array $options Options (from, attachments, etc.)
     * @return array Résultat avec success, data, error
     */
    public function send(string $email, string $subject, string $message, array $options = []): array;

    /**
     * Envoyer des emails en masse
     *
     * @param array $recipients Liste des adresses email
     * @param string $subject Sujet de l'email
     * @param string $message Contenu de l'email
     * @param array $options Options supplémentaires
     * @return array Résultat avec success, data (array des résultats), error
     */
    public function sendBulk(array $recipients, string $subject, string $message, array $options = []): array;

    /**
     * Envoyer un email avec template
     *
     * @param string $email Adresse email destinataire
     * @param string $templateId ID du template
     * @param array $variables Variables pour le template
     * @param array $options Options supplémentaires
     * @return array Résultat avec success, data, error
     */
    public function sendWithTemplate(string $email, string $templateId, array $variables = [], array $options = []): array;

    /**
     * Vérifier le statut d'un email
     *
     * @param string $messageId ID du message retourné lors de l'envoi
     * @return array Statut avec success, data (status, opened_at, clicked_at, etc.), error
     */
    public function checkStatus(string $messageId): array;

    /**
     * Valider une adresse email
     *
     * @param string $email Adresse à valider
     * @return bool True si valide
     */
    public function validateEmail(string $email): bool;

    /**
     * Obtenir les statistiques d'envoi
     *
     * @param array $options Période, filtres, etc.
     * @return array Statistiques avec success, data, error
     */
    public function getStatistics(array $options = []): array;

    /**
     * Obtenir les informations du provider
     *
     * @return array Infos (name, supports, limits, etc.)
     */
    public function getProviderInfo(): array;

    /**
     * Tester la connexion au provider
     *
     * @return array Résultat du test avec success, data, error
     */
    public function testConnection(): array;
}
