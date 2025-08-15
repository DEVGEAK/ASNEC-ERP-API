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
        'date_besoin',
        'priorite',
        'statut',
        'motif_rejet',
        'date_validation',
        'created_by',
        'updated_by'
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

    public function scopeBrouillons($query)
    {
        return $query->where('statut', 'BROUILLON');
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

    public function scopePartiellementSatisfaites($query)
    {
        return $query->where('statut', 'PARTIELLEMENT_SATISFAITE');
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

    public function canBeValidated(): bool
    {
        return $this->statut === 'BROUILLON' && $this->articles()->count() > 0;
    }

    public function canBeApproved(): bool
    {
        return $this->statut === 'VALIDEE';
    }

    public function canBeRejected(): bool
    {
        return in_array($this->statut, ['VALIDEE', 'APPROUVEE']);
    }
}
