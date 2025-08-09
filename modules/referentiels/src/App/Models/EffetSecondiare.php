<?php

namespace Asnec\Referentiels\App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class EffetSecondiare extends Model
{
    use HasFactory, SoftDeletes;

    protected $table = 'effet_secondaires';
    protected $guarded = [];
}
