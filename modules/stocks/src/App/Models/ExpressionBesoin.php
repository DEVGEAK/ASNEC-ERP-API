<?php

namespace Asnec\Stocks\App\Models;

use Asnec\Referentiels\App\Models\Article;
use Asnec\Referentiels\App\Models\Department;
use Asnec\Users\App\Models\User;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class ExpressionBesoin extends Model
{
    use HasFactory, SoftDeletes;

    protected $table = 'expression_besoins';
    
    protected $fillable = [
        'code_eb',
        'objet',
        'description',
        'demandeur_id',
        'departement_id',
        'date_emission',
        'module',
        'date_besoin',
        'priorite',
        'statut',
        'etat',
        'statut_archive',
        'type_expression',
        'motif_rejet',
        'text_visa',
        'text_validation',
        'text_annulation',
        'created_by',
        'updated_by',
        'validation_by',
        'visa_by',
        'rejet_by',
        'annulation_by',
        'traite_by',
        'archive_by',
        'date_validation',
        'date_visa',
        'date_rejet',
        'date_traite',
        'date_annulation',
        'date_archive'
    ];

    protected static function boot()
    {
        parent::boot();

        static::creating(function ($model) {
            $model->code_eb = self::generateCode();
        });
    }

    public static function generateCode()
    {
        $prefix = 'EB';
        $year = date('Y');
        $lastExpression = self::where('code_eb', 'like', "$prefix-$year-%")
            ->orderBy('id', 'desc')
            ->first();

        if ($lastExpression) {
            $lastNumber = (int) substr($lastExpression->code_eb, -3);
            $nextNumber = $lastNumber + 1;
        } else {
            $nextNumber = 1;
        }

        return $prefix . '-' . $year . '-' . str_pad($nextNumber, 3, '0', STR_PAD_LEFT);
    }

    protected $casts = [
        'date_emission' => 'date',
        'date_besoin' => 'date',
        'date_validation' => 'datetime',
        'date_visa' => 'datetime',
        'date_rejet' => 'datetime',
        'date_traite' => 'datetime',
        'date_annulation' => 'datetime',
        'date_archive' => 'datetime',
        'created_at' => 'datetime',
    ];

    public function demandeur(): \Illuminate\Database\Eloquent\Relations\BelongsTo
    {
        return $this->belongsTo(User::class, 'demandeur_id');
    }

    public function departement(): \Illuminate\Database\Eloquent\Relations\BelongsTo
    {
        return $this->belongsTo(Department::class, 'departement_id');
    }

    public function created_by(): \Illuminate\Database\Eloquent\Relations\BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function updated_by(): \Illuminate\Database\Eloquent\Relations\BelongsTo
    {
        return $this->belongsTo(User::class, 'updated_by');
    }

    public function validation_by(): \Illuminate\Database\Eloquent\Relations\BelongsTo
    {
        return $this->belongsTo(User::class, 'validation_by');
    }

    public function visa_by(): \Illuminate\Database\Eloquent\Relations\BelongsTo
    {
        return $this->belongsTo(User::class, 'visa_by');
    }

    public function rejet_by(): \Illuminate\Database\Eloquent\Relations\BelongsTo
    {
        return $this->belongsTo(User::class, 'rejet_by');
    }

    public function annulation_by(): \Illuminate\Database\Eloquent\Relations\BelongsTo
    {
        return $this->belongsTo(User::class, 'annulation_by');
    }

    public function traite_by(): \Illuminate\Database\Eloquent\Relations\BelongsTo
    {
        return $this->belongsTo(User::class, 'traite_by');
    }

    public function archive_by(): \Illuminate\Database\Eloquent\Relations\BelongsTo
    {
        return $this->belongsTo(User::class, 'archive_by');
    }

    public function articles(): \Illuminate\Database\Eloquent\Relations\HasMany
    {
        return $this->hasMany(ExpressionBesoinArticle::class, 'expression_besoin_id');
    }

    public function scopeByStatut($query, $statut)
    {
        return $query->where('statut', $statut);
    }

    public function scopeByPriorite($query, $priorite)
    {
        return $query->where('priorite', $priorite);
    }

    public function scopeByDemandeur($query, $demandeurId)
    {
        return $query->where('demandeur_id', $demandeurId);
    }

    public function scopeByDepartement($query, $departementId)
    {
        return $query->where('departement_id', $departementId);
    }

    public function scopeByEtat($query, $etat)
    {
        return $query->where('etat', $etat);
    }

    public function scopeByStatutArchivage($query, $statutArchivage)
    {
        return $query->where('statut_archive', $statutArchivage);
    }

    public function scopeByModule($query, $module)
    {
        return $query->where('module', $module);
    }

    public function scopeBrouillons($query)
    {
        return $query->where('statut', 'BROUILLON');
    }

    public function scopeVisees($query)
    {
        return $query->where('statut', 'VISEE');
    }

    public function scopeValidees($query)
    {
        return $query->where('statut', 'VALIDEE');
    }

    public function scopeApprouvees($query)
    {
        return $query->where('statut', 'APPROUVEE');
    }

    public function scopeRejetees($query)
    {
        return $query->where('statut', 'REJETEE');
    }

    public function scopeSatisfaites($query)
    {
        return $query->where('statut', 'SATISFAITE');
    }

    public function scopeEnAttente($query)
    {
        return $query->where('etat', 'EN_ATTENTE');
    }

    public function scopeTraitees($query)
    {
        return $query->where('etat', 'TRAITE');
    }

    public function scopeAnnulees($query)
    {
        return $query->where('etat', 'ANNULEE');
    }

    public function scopeArchivees($query)
    {
        return $query->where('statut_archive', 'ARCHIVEE');
    }

    public function scopeNonArchivees($query)
    {
        return $query->where('statut_archive', 'NON_ARCHIVEE');
    }

    public function scopeUrgent($query)
    {
        return $query->where('priorite', 'URGENT');
    }

    public function scopeHautePriorite($query)
    {
        return $query->where('priorite', 'HAUTE');
    }

    public function isModifiable(): bool
    {
        return in_array($this->statut, ['BROUILLON', 'REJETEE']);
    }

    public function canBeVised(): bool
    {
        return $this->statut === 'BROUILLON' && $this->articles()->count() > 0;
    }

    public function canBeValidated(): bool
    {
        return in_array($this->statut, ['BROUILLON', 'VISEE']) && $this->articles()->count() > 0;
    }

    public function canBeApproved(): bool
    {
        return $this->statut === 'VALIDEE';
    }

    public function canBeRejected(): bool
    {
        return in_array($this->statut, ['BROUILLON', 'VISEE', 'VALIDEE']) && $this->etat === 'EN_ATTENTE';
    }

    public function canBeTreated(): bool
    {
        return $this->statut === 'VALIDEE' && $this->etat === 'EN_ATTENTE';
    }

    public function canBeCancelled(): bool
    {
        return in_array($this->etat, ['EN_ATTENTE', 'TRAITE']);
    }

    public function canBeArchived(): bool
    {
        return $this->statut_archive === 'NON_ARCHIVEE';
    }
}
