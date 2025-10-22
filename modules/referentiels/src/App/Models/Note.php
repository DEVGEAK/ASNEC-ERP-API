<?php

namespace Asnec\Referentiels\App\Models;

use Asnec\Users\app\Models\User;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class Note extends Model
{
    use HasFactory, SoftDeletes;

    protected $guarded = [];

    public function tiers()
    {
        return $this->belongsTo(Tiers::class, 'tiers_id');
    }

    public function opportunite()
    {
        return $this->belongsTo(Opportunite::class, 'opportunite_id');
    }

    public function lead()
    {
        return $this->belongsTo(Lead::class, 'lead_id');
    }

    public function created_by()
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function updated_by()
    {
        return $this->belongsTo(User::class, 'updated_by');
    }

    public function delete_by()
    {
        return $this->belongsTo(User::class, 'delete_by');
    }
}

