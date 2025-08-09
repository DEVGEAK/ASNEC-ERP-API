<?php

namespace Asnec\Referentiels\App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;

class Pathologie extends Model
{
    use HasFactory, SoftDeletes;

    protected $table = 'pathologies';

    protected $guarded = [];

    public function departments(): BelongsToMany
    {
        return $this->belongsToMany(Department::class, 'pathologie_department')
            ->withPivot('is_active')
            ->withTimestamps();
    }
}
