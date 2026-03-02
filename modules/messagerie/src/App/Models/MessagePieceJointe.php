<?php

namespace Asnec\Messagerie\App\Models;

use Illuminate\Database\Eloquent\Model;

class MessagePieceJointe extends Model
{
    protected $table      = 'message_pieces_jointes';
    protected $guarded    = [];
    public    $timestamps = false;

    protected $casts = ['created_at' => 'datetime'];

    public function message()
    {
        return $this->belongsTo(Message::class, 'message_id');
    }

    public function reponse()
    {
        return $this->belongsTo(MessageReponse::class, 'reponse_id');
    }
}
