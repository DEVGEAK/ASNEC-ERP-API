<?php

namespace Asnec\Raa\App\Models;

use Asnec\Referentiels\App\Models\Prestation;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class ReductionPrestation extends Model
{
    use HasFactory, SoftDeletes;
    protected $table = 'reduction_prestation';

    protected $guarded = [];

    public function prestation(): \Illuminate\Database\Eloquent\Relations\BelongsTo
    {
        return $this->belongsTo(Prestation::class);
    }

    public function reduction(): \Illuminate\Database\Eloquent\Relations\BelongsTo
    {
        return $this->belongsTo(Reduction::class);
    }
}
