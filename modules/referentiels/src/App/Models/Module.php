<?php

namespace Asnec\Referentiels\App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class Module extends Model
{
    use HasFactory, SoftDeletes;

    protected $guarded = [];

    public function setp_module(): \Illuminate\Database\Eloquent\Relations\HasMany
    {
        return $this->hasMany(StepModule::class, "module_id");
    }
}
