<?php

namespace Asnec\Etablissement\App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class Cycle extends Model
{
    use HasFactory, SoftDeletes;

    protected $table = 'cycles';

    protected $guarded = [];

    protected $casts = [
        'status' => 'boolean',
    ];

    public function niveaux(): \Illuminate\Database\Eloquent\Relations\HasMany
    {
        return $this->hasMany(Niveau::class, 'cycle_id');
    }
}

