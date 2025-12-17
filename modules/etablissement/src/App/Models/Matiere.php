<?php

namespace Asnec\Etablissement\App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class Matiere extends Model
{
    use HasFactory, SoftDeletes;

    protected $table = 'matieres';

    protected $guarded = [];

    protected $casts = [
        'status' => 'boolean',
    ];
}

