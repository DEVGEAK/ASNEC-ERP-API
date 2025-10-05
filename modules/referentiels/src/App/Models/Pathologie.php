<?php

namespace Asnec\Referentiels\App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Pathologie extends Model
{
    use HasFactory, SoftDeletes;

    protected $table = 'pathologies';

    protected $guarded = [];

    protected $casts = [
        'status' => 'boolean',
        'gravite' => 'boolean',
        'seuil_alerte_epidemique' => 'integer',
    ];

    public function departments(): BelongsToMany
    {
        return $this->belongsToMany(Department::class, 'pathologie_department')
            ->withPivot('is_active')
            ->withTimestamps();
    }

    public function categoriePathologie(): BelongsTo
    {
        return $this->belongsTo(CategoriePathologie::class, 'categorie_pathologie_id');
    }
}
