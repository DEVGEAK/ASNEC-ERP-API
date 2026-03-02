<?php

namespace Asnec\Messagerie\App\Services;

use Asnec\Messagerie\App\Models\Message;
use Asnec\Messagerie\App\Models\PushSubscription;
use Minishlink\WebPush\Subscription;
use Minishlink\WebPush\WebPush;

class PushNotificationService
{
    private WebPush $webpush;

    public function __construct()
    {
        $auth = [
            'VAPID' => [
                'subject'    => config('app.url'),
                'publicKey'  => config('webpush.vapid.public_key'),
                'privateKey' => config('webpush.vapid.private_key'),
            ],
        ];

        $this->webpush = new WebPush($auth);
    }

    /** Envoie une notification push aux destinataires d'un nouveau message */
    public function notifierNouveauMessage(Message $message): void
    {
        $expediteur = $message->expediteur;
        $personne   = $expediteur?->agent?->personne;
        $nomExp     = $personne
            ? trim(($personne->prenom ?? '') . ' ' . ($personne->nom ?? ''))
            : ($expediteur?->username ?? 'Quelqu\'un');

        $payload = json_encode([
            'title'  => "Nouveau message de {$nomExp}",
            'body'   => $message->sujet,
            'url'    => '/messages',
            'icon'   => '/icons/icon-192x192.png',
        ]);

        $destinataireIds = $message->destinataires->pluck('user_id')->toArray();

        $subscriptions = PushSubscription::whereIn('user_id', $destinataireIds)->get();

        foreach ($subscriptions as $sub) {
            $this->webpush->queueNotification(
                Subscription::create([
                    'endpoint'        => $sub->endpoint,
                    'publicKey'       => $sub->p256dh_key,
                    'authToken'       => $sub->auth_key,
                    'contentEncoding' => 'aesgcm',
                ]),
                $payload
            );
        }

        // Envoyer en batch et supprimer les subscriptions expirées
        foreach ($this->webpush->flush() as $report) {
            if ($report->isSubscriptionExpired()) {
                PushSubscription::where('endpoint', $report->getRequest()->getUri()->__toString())->delete();
            }
        }
    }
}
