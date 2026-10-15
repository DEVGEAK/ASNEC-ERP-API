<?php

namespace Asnec\Tickets\App\Models;

use Illuminate\Database\Eloquent\Model;

class TicketCategorie extends Model
{
    protected $table = 'ticket_categories';

    protected $fillable = ['nom', 'couleur', 'icone', 'ordre', 'actif'];

    protected $casts = ['actif' => 'boolean', 'ordre' => 'integer'];

    public function tickets()
    {
        return $this->hasMany(Ticket::class, 'categorie_id');
    }
}
