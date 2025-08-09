<?php

namespace Asnec\Depenses\App\Models;

use Asnec\Referentiels\App\Models\Department;
use Asnec\Users\App\Models\User;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class BonEngagement extends Model
{
    use SoftDeletes, HasFactory;

    protected $guarded = [];

    public function documentEngagement()
    {
        return $this->belongsTo(DocumentEngagement::class);
    }

    public function createdBy()
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function updatedBy()
    {
        return $this->belongsTo(User::class, 'updated_by');
    }

    public function department()
    {
        return $this->belongsTo(Department::class, 'department_id');
    }
    
}
