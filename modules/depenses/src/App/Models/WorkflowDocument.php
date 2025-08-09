<?php

namespace Asnec\Depenses\App\Models;

use Asnec\Referentiels\App\Models\Department;
use Asnec\Users\App\Models\User;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class WorkflowDocument extends Model
{
    use HasFactory, SoftDeletes;

    protected $guarded = [];

    public function documentEngagement()
    {
        return $this->belongsTo(DocumentEngagement::class, 'document_engagement_id');
    }

    public function userSend()
    {
        return $this->belongsTo(User::class, 'user_send_id');
    }

    public function userReceive()
    {
        return $this->belongsTo(User::class, 'user_receive_id');
    }

    public function departmentReceive()
    {
        return $this->belongsTo(Department::class, 'department_receive_id');
    }

    public function departmentSend()
    {
        return $this->belongsTo(Department::class, 'department_send_id');
    }
    
}
