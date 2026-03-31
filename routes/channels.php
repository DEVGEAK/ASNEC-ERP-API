<?php

use Asnec\Messagerie\App\Models\Message;
use Asnec\Messagerie\App\Models\MessageDestinataire;
use Illuminate\Support\Facades\Broadcast;

// Le endpoint /broadcasting/auth doit passer par resolve.tenant (DB tenant)
// et check.token.expiration (notre auth custom) avant de valider les canaux.
Broadcast::routes(['middleware' => ['api', 'resolve.tenant', 'check.token.expiration']]);

Broadcast::channel('App.Models.User.{id}', function ($user, $id) {
    return (int) $user->id === (int) $id;
});

// Canal privé par utilisateur — nouveaux messages, réponses, confirmations de lecture
Broadcast::channel('user.{userId}', function ($user, $userId) {
    return (int) $user->id === (int) $userId;
});

// Canal privé par fil — indicateur de frappe
Broadcast::channel('thread.{messageId}', function ($user, $messageId) {
    $message = Message::find($messageId);
    if (! $message) {
        return false;
    }

    if ((int) $message->expediteur_id === (int) $user->id) {
        return true;
    }

    return MessageDestinataire::where('message_id', $messageId)
        ->where('user_id', $user->id)
        ->exists();
});

// Canal privé par entreprise — synchronisation du cache multi-utilisateurs
Broadcast::channel('entreprise.{entrepriseId}', function ($user, $entrepriseId) {
    $activeId = \Asnec\Comptabilite\App\Models\Entreprise::where('actif', true)->value('id');
    return $activeId && (int) $activeId === (int) $entrepriseId;
});

// Canal de présence — qui est en ligne sur la page messagerie
Broadcast::channel('presence-messagerie', function ($user) {
    $personne = $user->agent?->personne;
    $nom = $personne
        ? trim(($personne->prenom ?? '') . ' ' . ($personne->nom ?? ''))
        : $user->username;

    return [
        'id'  => $user->id,
        'nom' => $nom ?: $user->username,
    ];
});
