<?php

namespace Asnec\Depenses\App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class LigneBesoin extends Model
{
    use HasFactory, SoftDeletes;

    protected $guarded = [];

    public function expressionBesoin()
    {
        return $this->belongsTo(ExpressionBesoin::class);
    }
}
