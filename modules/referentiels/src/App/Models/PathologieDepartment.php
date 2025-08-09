<?php

namespace Asnec\Referentiels\App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class PathologieDepartment extends Model
{
    use HasFactory, SoftDeletes;

    protected $table = 'pathologie_department';

    protected $guarded = [];

    public function pathologie()
    {
        return $this->belongsTo(Pathologie::class, "pathologie_id");
    }

    public function department()
    {
        return $this->belongsTo(Department::class, "department_id");
    }
}
