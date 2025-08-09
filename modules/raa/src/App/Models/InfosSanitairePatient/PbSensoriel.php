<?php

namespace Asnec\Raa\App\Models\InfosSanitairePatient;

use Asnec\Users\App\Models\User;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class PbSensoriel extends Model
{
    use HasFactory, SoftDeletes;

    protected $table = "ant_pb_sensoriels";

    protected $guarded = [];

    public function infors_sanitaire()
    {
        return $this->belongsTo(InformationSanitaire::class, "informations_sanitaire_id");
    }

    public function created_by()
    {
        return $this->belongsTo(User::class, "created_by");
    }

    public function updated_by()
    {
        return $this->belongsTo(User::class, "updated_by");
    }
}
