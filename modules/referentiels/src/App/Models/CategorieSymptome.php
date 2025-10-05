<?php

namespace Asnec\Referentiels\App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class CategorieSymptome extends Model
{
    use HasFactory, SoftDeletes;

    protected $table = 'categorie_symptomes';

    protected $guarded = [];

    protected $casts = [
        'status' => 'boolean',
    ];
}
