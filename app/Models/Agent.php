<?php

namespace App\Models;


use Asnec\Consultations\App\Models\Consultation;
use Asnec\Raa\App\Models\RendezVous;
use Asnec\Referentiels\App\Models\Department;
use Asnec\Referentiels\App\Models\Fonction;
use Asnec\Referentiels\App\Models\Qualification;
use Asnec\Users\App\Models\User;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Database\Eloquent\SoftDeletes;

class Agent extends Model
{
    use HasFactory, SoftDeletes;

    protected $guarded = [];

    public function personne(): \Illuminate\Database\Eloquent\Relations\BelongsTo
    {
        return $this->belongsTo(Personne::class);
    }

    public function user(): \Illuminate\Database\Eloquent\Relations\HasOne
    {
        return $this->hasOne(User::class);
    }

    public function qualifications(): \Illuminate\Database\Eloquent\Relations\BelongsToMany
    {
        return $this->belongsToMany(Qualification::class, 'qualification_agent', 'agent_id', 'qualification_id');
    }

    public function fonctions(): \Illuminate\Database\Eloquent\Relations\BelongsToMany
    {
        return $this->belongsToMany(Fonction::class, 'fonction_agent', 'agent_id', 'fonction_id');
    }

    public function departments(): \Illuminate\Database\Eloquent\Relations\BelongsToMany
    {
        return $this->belongsToMany(Department::class, "agent_department",
            "agent_id", "department_id")
            ->withPivot(['start_date', 'end_date'])
            ->withTimestamps();
    }

    public function currentDepartment()
    {
        return $this->departments()
            ->where(function ($query) {
                $query->whereNull('agent_department.end_date')
                ->orWhere('agent_department.end_date', '>=', now());
            })
            ->orderBy('agent_department.start_date', 'desc')
            ->first();
    }
    public function getCurrentDepartmentAttribute()
    {
        return $this->departments()
            ->where(function ($query) {
                $query->whereNull('agent_department.end_date')
                    ->orWhere('agent_department.end_date', '>=', now());
            })
            ->orderBy('agent_department.start_date', 'desc')
            ->first();
    }

    public function getIdStructureAgent()
    {
        $department = $this->departments()
            ->where(function ($query) {
                $query->whereNull('agent_department.end_date')
                    ->orWhere('agent_department.end_date', '>=', now());
            })
            ->orderBy('agent_department.start_date', 'desc')
            ->first();

        return $department ? $department->id : null;
    }

    public function rendez_vous(): \Illuminate\Database\Eloquent\Relations\HasMany
    {
        return $this->hasMany(RendezVous::class);
    }

    public function consultations(): \Illuminate\Database\Eloquent\Relations\HasMany
    {
        return $this->hasMany(Consultation::class, "agent_id");
    }

    public function getCurrentDepartmentStepsAttribute()
    {
        $department = $this->currentDepartment;
        if (!$department) {
            return [];
        }

        return $department->step_module_departments()
            ->pluck('step_module_id')
            ->toArray();
    }

    /**
     * Create a new factory instance for the model.
     */
    protected static function newFactory()
    {
        return \Database\Factories\AgentFactory::new();
    }
}
