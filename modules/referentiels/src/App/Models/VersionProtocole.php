<?php

namespace Asnec\Referentiels\App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class VersionProtocole extends Model
{
    protected $table = 'version_protocoles';
    
    protected $guarded = [];

    public function protocoles(): \Illuminate\Database\Eloquent\Relations\HasMany
    {
        return $this->hasMany(Protocole::class, 'version_protocole_id');
    }
}