<?php

namespace Asnec\Messagerie\App\Services;

use Asnec\Messagerie\App\Models\Message;
use Asnec\Messagerie\App\Models\MessageDestinataire;
use Asnec\Messagerie\App\Models\MessageReponse;
use Asnec\Messagerie\Events\MessageLu;
use Asnec\Messagerie\Events\MessageRecu;
use Asnec\Messagerie\Events\MessageReponseRecue;
use Illuminate\Support\Facades\DB;

class MessageService
{
    // ─── Boîte de réception ──────────────────────────────────────────────────

    public function getBoiteReception(int $userId, int $perPage = 20)
    {
        return MessageDestinataire::where('user_id', $userId)
            ->where('type', 'a')
            ->where('archive', false)
            ->with([
                'message.expediteur.agent.personne',
                'message.reponses.expediteur.agent.personne',
                'message.piecesJointes',
            ])
            ->orderByDesc('created_at')
            ->paginate($perPage);
    }

    // ─── Boîte d'envoi ───────────────────────────────────────────────────────

    public function getBoiteEnvoi(int $userId, int $perPage = 20)
    {
        return Message::where('expediteur_id', $userId)
            ->whereNull('deleted_at')
            ->with([
                'destinataires.user.agent.personne',
                'reponses.expediteur.agent.personne',
                'piecesJointes',
            ])
            ->orderByDesc('created_at')
            ->paginate($perPage);
    }

    // ─── Compteur non lus ────────────────────────────────────────────────────

    public function getUnreadCount(int $userId): int
    {
        return MessageDestinataire::where('user_id', $userId)
            ->where('lu', false)
            ->where('archive', false)
            ->count();
    }

    // ─── Détail ──────────────────────────────────────────────────────────────

    public function getMessage(int $id, int $userId): ?Message
    {
        return Message::with([
            'expediteur.agent.personne',
            'destinataires.user.agent.personne',
            'reponses.expediteur.agent.personne',
            'reponses.piecesJointes',
            'piecesJointes',
        ])->find($id);
    }

    // ─── Envoi ───────────────────────────────────────────────────────────────

    public function sendMessage(int $expediteurId, array $data): Message
    {
        $message = DB::transaction(function () use ($expediteurId, $data) {
            $message = Message::create([
                'sujet'         => $data['sujet'],
                'corps'         => $data['corps'],
                'priorite'      => $data['priorite'] ?? 'normale',
                'expediteur_id' => $expediteurId,
            ]);

            foreach ($data['destinataires'] as $dest) {
                MessageDestinataire::create([
                    'message_id' => $message->id,
                    'user_id'    => $dest['user_id'],
                    'type'       => $dest['type'] ?? 'a',
                ]);
            }

            return $message->load([
                'expediteur.agent.personne',
                'destinataires.user.agent.personne',
            ]);
        });

        // Notifier chaque destinataire en temps réel
        foreach ($message->destinataires as $destinataire) {
            broadcast(new MessageRecu($message, $destinataire->user_id));
        }

        // Notifications push pour les destinataires hors ligne (non critique)
        try {
            app(PushNotificationService::class)->notifierNouveauMessage($message);
        } catch (\Throwable $e) {
            \Illuminate\Support\Facades\Log::warning('Push notification failed: ' . $e->getMessage());
        }

        return $message;
    }

    // ─── Lecture ─────────────────────────────────────────────────────────────

    public function markAsRead(int $messageId, int $userId): void
    {
        MessageDestinataire::where('message_id', $messageId)
            ->where('user_id', $userId)
            ->update(['lu' => true, 'lu_at' => now()]);

        // Notifier l'expéditeur que son message a été lu
        $message = Message::find($messageId);
        if ($message && $message->expediteur_id !== $userId) {
            broadcast(new MessageLu($messageId, $message->expediteur_id, $userId));
        }
    }

    public function markAllAsRead(int $userId): void
    {
        MessageDestinataire::where('user_id', $userId)
            ->where('lu', false)
            ->update(['lu' => true, 'lu_at' => now()]);
    }

    // ─── Favori ──────────────────────────────────────────────────────────────

    public function toggleFavori(int $messageId, int $userId): bool
    {
        $dest = MessageDestinataire::where('message_id', $messageId)
            ->where('user_id', $userId)
            ->firstOrFail();

        $dest->update(['favori' => !$dest->favori]);

        return (bool) $dest->favori;
    }

    // ─── Répondre ────────────────────────────────────────────────────────────

    public function reply(int $messageId, int $userId, string $corps): MessageReponse
    {
        $reponse = MessageReponse::create([
            'message_id'    => $messageId,
            'expediteur_id' => $userId,
            'corps'         => $corps,
        ]);

        $reponse->load('expediteur.agent.personne');

        // Récupérer tous les participants du fil (expéditeur + destinataires)
        $message = Message::with('destinataires')->find($messageId);
        if ($message) {
            $participantIds = $message->destinataires->pluck('user_id')->toArray();
            $participantIds[] = $message->expediteur_id;

            broadcast(new MessageReponseRecue($reponse, $participantIds));
        }

        return $reponse;
    }

    // ─── Archiver ────────────────────────────────────────────────────────────

    public function archiver(int $messageId, int $userId): void
    {
        MessageDestinataire::where('message_id', $messageId)
            ->where('user_id', $userId)
            ->update(['archive' => true]);
    }
}
