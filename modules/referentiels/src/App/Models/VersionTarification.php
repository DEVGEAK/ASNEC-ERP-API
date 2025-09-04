<?php

namespace Asnec\Referentiels\App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class VersionTarification extends Model
{
    use HasFactory, SoftDeletes;

    protected $guarded = [];

    protected $table = 'version_tarifications';

    protected $casts = [
        'date_debut' => 'date',
        'date_fin' => 'date',
    ];

    protected static function newFactory()
    {
        return \Asnec\Referentiels\database\factories\VersionTarificationFactory::new();
    }

    public function tarifications(): \Illuminate\Database\Eloquent\Relations\HasMany
    {
        return $this->hasMany(Tarification::class, 'version_tarification_id');
    }
}
