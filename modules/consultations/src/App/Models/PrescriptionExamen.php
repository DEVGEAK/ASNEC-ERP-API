<?php

namespace Asnec\Consultations\App\Models;

use App\Models\Agent;
use Asnec\Raa\App\Models\Reception;
use Asnec\Users\App\Models\User;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class PrescriptionExamen extends Model
{
    use HasFactory, SoftDeletes;

    protected $table = 'prescription_examens';

    protected $guarded = [];

    protected $casts = [
        'date_prescription' => 'datetime',
    ];

    public function consultation(): \Illuminate\Database\Eloquent\Relations\BelongsTo
    {
        return $this->belongsTo(Consultation::class, 'consultation_id');
    }

    public function reception(): \Illuminate\Database\Eloquent\Relations\BelongsTo
    {
        return $this->belongsTo(Reception::class, 'reception_id');
    }

    public function prescripteur(): \Illuminate\Database\Eloquent\Relations\BelongsTo
    {
        return $this->belongsTo(Agent::class, 'prescripteur_id');
    }

    public function examens(): \Illuminate\Database\Eloquent\Relations\HasMany
    {
        return $this->hasMany(ExamenPrescrit::class, 'prescription_examen_id');
    }

    public function examen(): \Illuminate\Database\Eloquent\Relations\HasOne
    {
        return $this->hasOne(ExamenPrescrit::class, 'prescription_examen_id');
    }

    public function created_by(): \Illuminate\Database\Eloquent\Relations\BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function updated_by(): \Illuminate\Database\Eloquent\Relations\BelongsTo
    {
        return $this->belongsTo(User::class, 'updated_by');
    }
}
