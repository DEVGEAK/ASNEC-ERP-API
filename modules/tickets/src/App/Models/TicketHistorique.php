<?php

namespace Asnec\Tickets\App\Models;

use Asnec\Users\App\Models\User;
use Illuminate\Database\Eloquent\Model;

class TicketHistorique extends Model
{
    protected $table = 'ticket_historique';

    public $timestamps = false;

    protected $fillable = ['ticket_id', 'user_id', 'champ_modifie', 'ancienne_valeur', 'nouvelle_valeur'];

    protected $casts = ['created_at' => 'datetime'];

    public function user()
    {
        return $this->belongsTo(User::class, 'user_id');
    }
}
