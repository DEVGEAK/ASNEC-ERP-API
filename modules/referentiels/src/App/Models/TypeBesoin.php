<?php

namespace Asnec\Referentiels\App\Models;

use Asnec\Depenses\App\Models\ExpressionBesoin;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class TypeBesoin extends Model
{
    use HasFactory, SoftDeletes;

    protected $table = "type_besoins";

    protected $guarded = [];

    public function expressionBesoins(): \Illuminate\Database\Eloquent\Relations\HasMany
    {
        return $this->hasMany(ExpressionBesoin::class, 'type_besoin_id');
    }
}
