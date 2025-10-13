<?php

namespace Asnec\Referentiels\App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class SourceProtocole extends Model
{
    protected $table = 'sources_protocole';
    
    protected $guarded = [];

    public function protocoles(): \Illuminate\Database\Eloquent\Relations\HasMany
    {
        return $this->hasMany(Protocole::class, 'source_id');
    }
}