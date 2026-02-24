<?php

namespace App\Services;

use App\Jobs\EnvoyerNotificationJob;

/**
 * Service générique d'envoi de notifications.
 *
 * Peut être utilisé depuis n'importe quel module :
 *
 *   NotificationService::envoyer(
 *       userIds      : [$userId1, $userId2],
 *       module       : 'crm',
 *       type         : 'rappel_activite_j',
 *       titre        : 'Rappel du jour : Réunion client',
 *       message      : 'Votre activité est prévue aujourd\'hui.',
 *       options      : [
 *           'action_url'      => '/crm/activites/12',
 *           'icon'            => 'i-heroicons-calendar-days',
 *           'icon_color'      => 'red',
 *           'reference_id'    => 12,
 *           'reference_type'  => ActiviteCrm::class,
 *           'reference_label' => 'Réunion client',
 *           'envoyer_email'   => true,
 *           'envoyer_sms'     => true,
 *       ]
 *   );
 */
class NotificationService
{
    /**
     * Dispatcher une notification vers un ou plusieurs utilisateurs.
     *
     * @param  array|int  $userIds   Un ou plusieurs IDs utilisateur
     * @param  string     $module    Module source ('crm', 'rh', 'stock'…)
     * @param  string     $type      Type métier ('rappel_activite_j', 'alerte_stock'…)
     * @param  string     $titre     Titre court de la notification
     * @param  string     $message   Corps détaillé du message
     * @param  array      $options   Options supplémentaires (voir ci-dessous) :
     *   - action_url      (string|null)  URL relative frontend pour la redirection
     *   - icon            (string)       Nom d'icône Heroicons
     *   - icon_color      (string)       Couleur Tailwind (blue, orange, red, green…)
     *   - reference_id    (int|null)     ID de l'entité source
     *   - reference_type  (string|null)  Classe Eloquent de l'entité source
     *   - reference_label (string|null)  Nom lisible de l'entité source
     *   - envoyer_email   (bool)         Envoyer également un email
     *   - envoyer_sms     (bool)         Envoyer également un SMS
     *   - sujet_email     (string|null)  Sujet email (titre par défaut)
     *   - queue           (string|null)  Nom de la queue (null = default)
     */
    public static function envoyer(
        array|int $userIds,
        string    $module,
        string    $type,
        string    $titre,
        string    $message,
        array     $options = [],
    ): void {
        // Normalisation et dédoublonnage
        $userIds = array_values(
            array_unique(
                array_filter(
                    is_array($userIds) ? $userIds : [$userIds]
                )
            )
        );

        if (empty($userIds)) {
            return;
        }

        $job = new EnvoyerNotificationJob(
            userIds:        $userIds,
            module:         $module,
            type:           $type,
            titre:          $titre,
            message:        $message,
            actionUrl:      $options['action_url']      ?? null,
            icon:           $options['icon']            ?? 'i-heroicons-bell-solid',
            iconColor:      $options['icon_color']      ?? 'blue',
            referenceId:    $options['reference_id']    ?? null,
            referenceType:  $options['reference_type']  ?? null,
            referenceLabel: $options['reference_label'] ?? null,
            envoyerEmail:   $options['envoyer_email']   ?? false,
            envoyerSms:     $options['envoyer_sms']     ?? false,
            sujetEmail:     $options['sujet_email']     ?? null,
        );

        // Permet de surcharger la queue si besoin
        if (!empty($options['queue'])) {
            $job->onQueue($options['queue']);
        }

        dispatch($job);
    }
}
