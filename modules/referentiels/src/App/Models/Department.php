<?php

namespace Asnec\Referentiels\App\Models;

use App\Models\Agent;
use Asnec\Consultations\App\Models\Consultation;
use Asnec\Crm\App\Models\Tiers;
use Asnec\Raa\App\Models\Assurance;
use Asnec\Stocks\App\Models\LotArticle;
use Asnec\Users\App\Models\User;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class Department extends Model
{
    use HasFactory, SoftDeletes;

    protected $guarded = [];

    protected static function newFactory()
    {
        return \Asnec\Referentiels\database\factories\DepartmentFactory::new();
    }

    protected $casts = [
        'status' => 'boolean',
        'visible_acceuil' => 'boolean',
        'service_urgence' => 'boolean',
        'latitude' => 'decimal:8',
        'longitude' => 'decimal:8',
        'pourcentage_partenaire_pres' => 'integer',
        'date_debut_travaux' => 'date',
        'date_fin_travaux' => 'date',
    ];

    public function agents(): \Illuminate\Database\Eloquent\Relations\BelongsToMany
    {
        return $this->belongsToMany(Agent::class, "agent_department",
            "department_id", "agent_id")->withPivot(["start_date", "end_date"]);
    }

    public function prestations(): \Illuminate\Database\Eloquent\Relations\BelongsToMany
    {
        return $this->belongsToMany(Prestation::class, 'departement_prestation',
            'department_id', 'prestation_id');
    }

    public function created_by(): \Illuminate\Database\Eloquent\Relations\BelongsTo
    {
        return $this->belongsTo(User::class, "created_by");
    }
    public function updated_by(): \Illuminate\Database\Eloquent\Relations\BelongsTo
    {
        return $this->belongsTo(User::class, "updated_by");
    }

    public function assurances(): \Illuminate\Database\Eloquent\Relations\HasMany
    {
        return $this->hasMany(Assurance::class);
    }

    public function consultations(): \Illuminate\Database\Eloquent\Relations\HasMany
    {
        return $this->hasMany(Consultation::class, "department_id");
    }

    public function enfants(): \Illuminate\Database\Eloquent\Relations\HasMany
    {
        return $this->hasMany(Department::class, "parent_id");
    }

    public function step_module_departments(): \Illuminate\Database\Eloquent\Relations\HasMany
    {
        return $this->hasMany(StepModuleDepartment::class, "department_id");
    }

    public function parent(): \Illuminate\Database\Eloquent\Relations\BelongsTo
    {
        return $this->belongsTo(Department::class, "parent_id");
    }

    public function tiers(): \Illuminate\Database\Eloquent\Relations\BelongsTo
    {
        return $this->belongsTo(Tiers::class, "tiers_id");
    }

    public function lots(): \Illuminate\Database\Eloquent\Relations\HasMany
    {
        return $this->hasMany(LotArticle::class, 'entrepot_id');
    }
}
