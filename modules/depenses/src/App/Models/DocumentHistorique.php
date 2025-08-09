<?php

namespace Asnec\Depenses\App\Models;

use Asnec\Referentiels\App\Models\Department;
use Asnec\Users\App\Models\User;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class DocumentHistorique extends Model
{
    use HasFactory, SoftDeletes;

    protected $guarded = [];

    public function documentEngagement(): \Illuminate\Database\Eloquent\Relations\BelongsTo
    {
        return $this->belongsTo(DocumentEngagement::class, 'document_engagement_id');
    }

    public function user(): \Illuminate\Database\Eloquent\Relations\BelongsTo
    {
        return $this->belongsTo(User::class, 'user_id');
    }

    public function departmentSender(): \Illuminate\Database\Eloquent\Relations\BelongsTo
    {
        return $this->belongsTo(Department::class, 'department_sender_id');
    }

}
