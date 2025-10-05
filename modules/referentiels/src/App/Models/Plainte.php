<?php

namespace Asnec\Referentiels\App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Plainte extends Model
{
    use HasFactory, SoftDeletes;

    protected $table = 'plaintes';

    protected $guarded = [];

    protected $casts = [
        'status' => 'boolean',
        'categorie_plainte_id' => 'integer',
    ];

    public function departments(): BelongsToMany
    {
        return $this->belongsToMany(Department::class, 'plainte_department')
            ->withPivot('is_active')
            ->withTimestamps();
    }

    public function categoriePlainte(): BelongsTo
    {
        return $this->belongsTo(CategoriePlainte::class, 'categorie_plainte_id');
    }
}
