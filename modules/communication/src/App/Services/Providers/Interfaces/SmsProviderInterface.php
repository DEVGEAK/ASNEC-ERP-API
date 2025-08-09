<?php

namespace Asnec\Communication\App\Services\Providers\Interfaces;
interface SmsProviderInterface
{
    /**
     * Envoyer un SMS simple
     *
     * @param string $phone Numéro de téléphone
     * @param string $message Contenu du message
     * @param array $options Options supplémentaires (from, flash, etc.)
     * @return array Résultat avec success, data, error
     */
    public function send(string $phone, string $message, array $options = []): array;

    /**
     * Envoyer des SMS en masse
     *
     * @param array $recipients Liste des numéros de téléphone
     * @param string $message Contenu du message
     * @param array $options Options supplémentaires
     * @return array Résultat avec success, data (array des résultats), error
     */
    public function sendBulk(array $recipients, string $message, array $options = []): array;

    /**
     * Vérifier le statut d'un message
     *
     * @param string $messageId ID du message retourné lors de l'envoi
     * @return array Statut avec success, data (status, delivered_at, etc.), error
     */
    public function checkStatus(string $messageId): array;

    /**
     * Obtenir le solde/crédit disponible de l'hôpital chez le provider
     *
     * @return array Solde avec success, data (balance, currency), error
     */
    public function getBalance(): array;

    /**
     * Valider un numéro de téléphone pour ce provider
     *
     * @param string $phone Numéro à valider
     * @return bool True si valide pour ce provider
     */
    public function validatePhone(string $phone): bool;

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
