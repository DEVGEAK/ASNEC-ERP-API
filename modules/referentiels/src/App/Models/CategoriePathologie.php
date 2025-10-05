<?php

namespace Asnec\Referentiels\App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class CategoriePathologie extends Model
{
    use HasFactory, SoftDeletes;

    protected $table = 'categorie_pathologies';

    protected $guarded = [];

    protected $casts = [
        'status' => 'boolean',
    ];
}
