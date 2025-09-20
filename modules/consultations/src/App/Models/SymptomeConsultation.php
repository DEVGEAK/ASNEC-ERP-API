<?php

namespace Asnec\Consultations\App\Models;

use Asnec\Referentiels\App\Models\Plainte;
use Asnec\Referentiels\App\Models\Symptome;
use Asnec\Users\App\Models\User;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class SymptomeConsultation extends Model
{
    use HasFactory, SoftDeletes;

    protected $table = 'symptome_consultation';

    protected $guarded = [];

    public function consultation(): \Illuminate\Database\Eloquent\Relations\BelongsTo
    {
        return $this->belongsTo(Consultation::class, "consultation_id");
    }

    public function created_by(): \Illuminate\Database\Eloquent\Relations\BelongsTo
    {
        return $this->belongsTo(User::class, "created_by");
    }

    public function updated_by(): \Illuminate\Database\Eloquent\Relations\BelongsTo
    {
        return $this->belongsTo(User::class, "updated_by");
    }

    public function symptome(): \Illuminate\Database\Eloquent\Relations\BelongsTo
    {
        return $this->belongsTo(Symptome::class, "symptome_id");
    }
}
