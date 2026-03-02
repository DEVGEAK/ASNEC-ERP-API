<?php

namespace Asnec\Messagerie\App\Models;

use Illuminate\Database\Eloquent\Model;

class MessageDestinataire extends Model
{
    protected $table   = 'message_destinataires';
    protected $guarded = [];

    protected $casts = [
        'lu'     => 'boolean',
        'favori' => 'boolean',
        'archive' => 'boolean',
        'lu_at'  => 'datetime',
    ];

    public function message()
    {
        return $this->belongsTo(Message::class, 'message_id');
    }

    public function user()
    {
        return $this->belongsTo(\Asnec\Users\App\Models\User::class, 'user_id')
                    ->with('agent.personne');
    }
}
