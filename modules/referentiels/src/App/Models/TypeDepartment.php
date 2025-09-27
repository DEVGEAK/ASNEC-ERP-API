<?php

namespace Asnec\Referentiels\App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class TypeDepartment extends Model
{
    use HasFactory, SoftDeletes;

    protected $table = "type_departments";

    protected $guarded = [];

    protected static function newFactory()
    {
        return \Asnec\Referentiels\database\factories\TypeDepartmentFactory::new();
    }

    public function created_by(): \Illuminate\Database\Eloquent\Relations\BelongsTo
    {
        return $this->belongsTo(\Asnec\Users\app\Models\User::class, "created_by");
    }

    public function updated_by(): \Illuminate\Database\Eloquent\Relations\BelongsTo
    {
        return $this->belongsTo(\Asnec\Users\app\Models\User::class, "updated_by");
    }
}
