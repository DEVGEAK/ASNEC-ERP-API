<?php

namespace Asnec\Referentiels\App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class StepModuleDepartment extends Model
{
    use HasFactory;

    protected $guarded = [];

    public function setp_module(): \Illuminate\Database\Eloquent\Relations\BelongsTo
    {
        return $this->belongsTo(StepModule::class, "step_module_id");
    }

    public function department(): \Illuminate\Database\Eloquent\Relations\BelongsTo
    {
        return $this->belongsTo(Department::class, "department_id");
    }
}
