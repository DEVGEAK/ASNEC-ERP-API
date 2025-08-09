<?php

namespace Asnec\Raa\App\Models;

use Asnec\Users\App\Models\User;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class HistoriqueCreateEdit extends Model
{
    use HasFactory;

    protected $table = 'historique_create_edit';

    protected $guarded = [];

    public function patient()
    {
        return $this->belongsTo(Patient::class, 'patient_id');
    }

    public function created_by()
    {
        return $this->belongsTo(User::class, 'created_by');
    }
} 