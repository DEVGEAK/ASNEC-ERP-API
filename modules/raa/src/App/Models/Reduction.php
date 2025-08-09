<?php

namespace Asnec\Raa\App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class Reduction extends Model
{
    use HasFactory, SoftDeletes;

    protected $table = 'reductions';

    protected $guarded = [];

    public function facture(): \Illuminate\Database\Eloquent\Relations\BelongsTo
    {
        return $this->belongsTo(Facture::class, 'facture_id');
    }

    public function reduction_prestations(): \Illuminate\Database\Eloquent\Relations\HasMany
    {
        return $this->hasMany(ReductionPrestation::class);
    }
}
