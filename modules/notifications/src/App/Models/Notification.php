<?php

namespace Asnec\Notifications\App\Models;

use Illuminate\Database\Eloquent\Model;

class Notification extends Model
{
    protected $table = 'notifications';

    protected $guarded = [];

    protected $casts = [
        'lu'           => 'boolean',
        'lu_at'        => 'datetime',
        'reference_id' => 'integer',
    ];
}
