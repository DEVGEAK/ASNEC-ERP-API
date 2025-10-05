<?php

namespace Asnec\Referentiels\App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Symptome extends Model
{
    use HasFactory, SoftDeletes;

    protected $table = 'symptomes';

    protected $guarded = [];

    protected $casts = [
        'status' => 'boolean',
        'categorie_symptome_id' => 'integer',
    ];

    public function departments(): BelongsToMany
    {
        return $this->belongsToMany(Department::class, 'symptome_department')
            ->withPivot('is_active')
            ->withTimestamps();
    }

    public function categorieSymptome(): BelongsTo
    {
        return $this->belongsTo(CategorieSymptome::class, 'categorie_symptome_id');
    }
}
