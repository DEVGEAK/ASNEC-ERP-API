<?php

namespace Asnec\Tickets\App\Models;

use Illuminate\Database\Eloquent\Model;

class SlaRegle extends Model
{
    protected $table = 'ticket_sla_regles';

    protected $guarded = [];

    protected $casts = [
        'actif'            => 'boolean',
        'delai_reponse'    => 'integer',
        'delai_resolution' => 'integer',
    ];
}
