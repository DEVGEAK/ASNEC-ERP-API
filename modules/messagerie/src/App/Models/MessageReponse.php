<?php

namespace Asnec\Messagerie\App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class MessageReponse extends Model
{
    use SoftDeletes;

    protected $table   = 'message_reponses';
    protected $guarded = [];

    public function message()
    {
        return $this->belongsTo(Message::class, 'message_id');
    }

    public function expediteur()
    {
        return $this->belongsTo(\Asnec\Users\App\Models\User::class, 'expediteur_id')
                    ->with('agent.personne');
    }

    public function piecesJointes()
    {
        return $this->hasMany(MessagePieceJointe::class, 'reponse_id');
    }
}
