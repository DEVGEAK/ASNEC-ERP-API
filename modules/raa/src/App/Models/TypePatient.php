<?php

namespace Asnec\Raa\App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class TypePatient extends Model
{
    use HasFactory, SoftDeletes;

    protected $table = 'type_patients';

    protected $guarded = [];

    public function patient(): \Illuminate\Database\Eloquent\Relations\BelongsTo
    {
        return $this->belongsTo(Patient::class);
    }

    public function assurances(): \Illuminate\Database\Eloquent\Relations\HasMany
    {
        return $this->hasMany(Assurance::class);
    }
}
