<?php

namespace Asnec\Referentiels\App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class StepModule extends Model
{
    use HasFactory, SoftDeletes;

    protected $guarded = [];

    protected $table = "step_modules";

    public function module(): \Illuminate\Database\Eloquent\Relations\BelongsTo
    {
        return $this->belongsTo(Module::class, "module_id");
    }

    public function step_module_departments(): \Illuminate\Database\Eloquent\Relations\BelongsTo
    {
        return $this->belongsTo(StepModuleDepartment::class, "step_module_id");
    }
}
