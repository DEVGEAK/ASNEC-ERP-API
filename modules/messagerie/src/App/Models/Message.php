<?php

namespace Asnec\Messagerie\App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class Message extends Model
{
    use SoftDeletes;

    protected $table   = 'messages';
    protected $guarded = [];

    public function expediteur()
    {
        return $this->belongsTo(\Asnec\Users\App\Models\User::class, 'expediteur_id')
                    ->with('agent.personne');
    }

    public function destinataires()
    {
        return $this->hasMany(MessageDestinataire::class, 'message_id');
    }

    public function reponses()
    {
        return $this->hasMany(MessageReponse::class, 'message_id')
                    ->orderBy('created_at');
    }

    /** Pièces jointes directement sur le message (pas sur une réponse) */
    public function piecesJointes()
    {
        return $this->hasMany(MessagePieceJointe::class, 'message_id')
                    ->whereNull('reponse_id');
    }
}
