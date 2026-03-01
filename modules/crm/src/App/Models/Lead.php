<?php

namespace Asnec\Crm\App\Models;

use App\Models\Agent;
use Asnec\Crm\Facades\CrmCode;
use Asnec\Users\app\Models\User;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class Lead extends Model
{
    use HasFactory, SoftDeletes;

    protected $table = 'leads';
    protected $guarded = [];

    protected $casts = [
        'date_derniere_interaction' => 'datetime',
        'score' => 'integer',
        'type' => 'string',
        'budget_estimatif' => 'decimal:2',
        'budget_valide' => 'decimal:2',
        'montant_previsionnel' => 'decimal:2',
        'montant_final' => 'decimal:2',
        'nombre_relance_planifie' => 'integer',
        'nombre_relance_realise' => 'integer',
        'nombre_activite_planifie' => 'integer',
        'nombre_activite_realise' => 'integer',
        'nombre_proposition_effectuee' => 'integer',
    ];

    protected $with = ['sourceLead', 'secteurActivite'];

    protected static function booted(): void
    {
        static::creating(function (Lead $lead) {
            if (empty($lead->code_lead_sys)) {
                $lead->code_lead_sys = CrmCode::lead();
            }
        });
    }

    /**
     * Relation avec SourceLead
     */
    public function sourceLead()
    {
        return $this->belongsTo(SourceLead::class, 'source_leads_id');
    }

    /**
     * Relation avec SecteurActiviteTiers
     */
    public function secteurActivite()
    {
        return $this->belongsTo(SecteurActiviteTiers::class, 'secteur_activite_id');
    }

    /**
     * Relation avec Equipe
     */
    public function equipe()
    {
        return $this->belongsTo(Equipe::class, 'equipe_id');
    }

    /**
     * Relation avec Ville
     */
    public function ville()
    {
        return $this->belongsTo(Ville::class, 'ville_id');
    }

    /**
     * Relation avec RaisonPerte
     */
    public function raisonPerte()
    {
        return $this->belongsTo(RaisonPerte::class, 'raison_perte_id');
    }

    /**
     * Relation avec RaisonGagne
     */
    public function raisonGagne()
    {
        return $this->belongsTo(RaisonGagne::class, 'raison_gagne_id');
    }

    /**
     * Relation avec les agents assignés (via table pivot)
     */
    public function agents()
    {
        return $this->belongsToMany(Agent::class, 'leads_agents', 'lead_id', 'agent_id')
                    ->withPivot('date_assignation', 'actif', 'note')
                    ->withTimestamps();
    }

    /**
     * Relation avec LeadAgent directement
     */
    public function leadsAgents()
    {
        return $this->hasMany(LeadAgent::class, 'lead_id');
    }

    /**
     * Relation avec les relances
     */
    public function relances()
    {
        return $this->hasMany(SuiviRelanceTiers::class, 'lead_id');
    }

    /**
     * Relation avec les contacts du lead
     */
    public function contacts()
    {
        return $this->hasMany(LeadContact::class, 'lead_id');
    }

    /**
     * Relation avec l'historique du lead
     */
    public function historiques()
    {
        return $this->hasMany(HistoriqueLead::class, 'lead_id')->orderBy('created_at', 'desc');
    }

    /**
     * Audit - Créé par
     */
    public function created_by()
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    /**
     * Audit - Modifié par
     */
    public function updated_by()
    {
        return $this->belongsTo(User::class, 'updated_by');
    }

    /**
     * Audit - Supprimé par
     */
    public function delete_by()
    {
        return $this->belongsTo(User::class, 'delete_by');
    }

    /**
     * Relation avec les opportunités créées depuis ce lead
     */
    public function opportunites()
    {
        return $this->hasMany(Opportunite::class, 'lead_id');
    }
}

