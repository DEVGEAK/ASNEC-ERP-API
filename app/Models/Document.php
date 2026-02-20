<?php

namespace App\Models;

use Asnec\Users\App\Models\User;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class Document extends Model
{
    use HasFactory, SoftDeletes;

    protected $table = "documents";

    protected $guarded = [];

    public function created_by()
    {
        return $this->belongsTo(User::class, "created_by");
    }

    public function updated_by()
    {
        return $this->belongsTo(User::class, "updated_by");
    }

    public function opportunite()
    {
        return $this->belongsTo(\Asnec\Crm\App\Models\Opportunite::class, 'opportunite_id');
    }

    public function lead()
    {
        return $this->belongsTo(\Asnec\Crm\App\Models\Lead::class, 'lead_id');
    }
}
