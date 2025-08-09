<?php

namespace Asnec\Raa\App\Models;

use App\Models\Agent;
use Asnec\Consultations\App\Models\Consultation;
use Asnec\Referentiels\App\Models\Department;
use Asnec\Users\App\Models\User;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;
use Modules\Raa\Database\factories\RendezVousFactory;

class RendezVous extends Model
{
    use HasFactory, SoftDeletes;

    protected $table = "rendez_vous";

    protected $guarded = [];

    /**
     * Create a new factory instance for the model.
     */
    protected static function newFactory()
    {
        return RendezVousFactory::new();
    }

    public function patient(): \Illuminate\Database\Eloquent\Relations\BelongsTo
    {
        return $this->belongsTo(Patient::class);
    }

    public function agent(): \Illuminate\Database\Eloquent\Relations\BelongsTo
    {
        return $this->belongsTo(Agent::class);
    }

    public function department(): \Illuminate\Database\Eloquent\Relations\BelongsTo
    {
        return $this->belongsTo(Department::class);
    }

    public function consultation(): \Illuminate\Database\Eloquent\Relations\BelongsTo
    {
        return $this->belongsTo(Consultation::class);
    }

    public function created_by(): \Illuminate\Database\Eloquent\Relations\BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function updated_by(): \Illuminate\Database\Eloquent\Relations\BelongsTo
    {
        return $this->belongsTo(User::class, 'updated_by');
    }

    public function delete_by(): \Illuminate\Database\Eloquent\Relations\BelongsTo
    {
        return $this->belongsTo(User::class, 'deleted_by');
    }

    public function parent(): \Illuminate\Database\Eloquent\Relations\BelongsTo
    {
        return $this->belongsTo(RendezVous::class, "parent_id");
    }

    public function enfants(): \Illuminate\Database\Eloquent\Relations\HasMany
    {
        return $this->hasMany(RendezVous::class, "parent_id");
    }

    public static function boot()
    {
        parent::boot();
        static::deleting(function ($rendezVous) {
            $rendezVous->deleted_by = optional(auth())->id() ?? 1;
            $rendezVous->save();
        });
    }
}
