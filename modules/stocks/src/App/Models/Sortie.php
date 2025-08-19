<?php

namespace Asnec\Stocks\App\Models;

use Asnec\Referentiels\App\Models\Department;
use Asnec\Referentiels\App\Models\Tiers;
use Asnec\Users\App\Models\User;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class Sortie extends Model
{
    use HasFactory, SoftDeletes;

    protected $guarded = [];

    protected static function boot()
    {
        parent::boot();
        
        static::creating(function ($model) {
            $model->code_sortie = self::generateCode();
        });
    }

    public static function generateCode()
    {
        $prefix = 'SOR';
        $lastSortie = self::withTrashed()->orderBy('id', 'desc')->first();
        $nextNumber = $lastSortie ? $lastSortie->id + 1 : 1;
        
        return $prefix . str_pad($nextNumber, 6, '0', STR_PAD_LEFT);
    }

    protected $casts = [
        'date_sortie' => 'date',
        'date_livraison_prevue' => 'date',
        'date_programme' => 'date',
        'montant_total' => 'decimal:2',
        'validated_at' => 'datetime',
    ];

    // Relations
    public function entrepotOrigine(): \Illuminate\Database\Eloquent\Relations\BelongsTo
    {
        return $this->belongsTo(Department::class, 'id_entrepot_origine');
    }

    public function tiersDestination(): \Illuminate\Database\Eloquent\Relations\BelongsTo
    {
        return $this->belongsTo(Tiers::class, 'id_tiers_destination');
    }

    public function chantierDestination(): \Illuminate\Database\Eloquent\Relations\BelongsTo
    {
        return $this->belongsTo(Department::class, 'id_chantier_destination');
    }

    public function entrepotDestination(): \Illuminate\Database\Eloquent\Relations\BelongsTo
    {
        return $this->belongsTo(Department::class, 'id_entrepot_destination');
    }

    public function expressionBesoin(): \Illuminate\Database\Eloquent\Relations\BelongsTo
    {
        return $this->belongsTo(ExpressionBesoin::class, 'id_expression_besoin');
    }

    public function commande(): \Illuminate\Database\Eloquent\Relations\BelongsTo
    {
        return $this->belongsTo(Commande::class, 'commande_id');
    }

    public function created_by(): \Illuminate\Database\Eloquent\Relations\BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function validated_by(): \Illuminate\Database\Eloquent\Relations\BelongsTo
    {
        return $this->belongsTo(User::class, 'validated_by');
    }

    public function articles(): \Illuminate\Database\Eloquent\Relations\HasMany
    {
        return $this->hasMany(SortieArticle::class, 'sortie_id');
    }

    // Scopes
    public function scopeByType($query, $type)
    {
        return $query->where('type_sortie', $type);
    }

    public function scopeByStatut($query, $statut)
    {
        return $query->where('statut', $statut);
    }

    public function scopeByEtat($query, $etat)
    {
        return $query->where('etat', $etat);
    }

    public function scopeByEntrepotOrigine($query, $entrepotId)
    {
        return $query->where('id_entrepot_origine', $entrepotId);
    }

    public function scopeByTiersDestination($query, $tiersId)
    {
        return $query->where('id_tiers_destination', $tiersId);
    }

    public function scopeValidees($query)
    {
        return $query->where('etat', 'VALIDEE');
    }

    public function scopeBrouillons($query)
    {
        return $query->where('etat', 'BROUILLON');
    }

    public function scopeImmediat($query)
    {
        return $query->where('statut', 'IMMEDIAT');
    }

    public function scopeProgramme($query)
    {
        return $query->where('statut', 'PROGRAMME');
    }

    // Méthodes utilitaires
    public function isValidee(): bool
    {
        return $this->etat === 'VALIDEE';
    }

    public function isBrouillon(): bool
    {
        return $this->etat === 'BROUILLON';
    }

    public function isProgramme(): bool
    {
        return $this->statut === 'PROGRAMME';
    }

    public function isImmediat(): bool
    {
        return $this->statut === 'IMMEDIAT';
    }

    public function calculateTotal(): float
    {
        return $this->articles->sum(function ($article) {
            return $article->quantite_sortie * $article->prix_unitaire;
        });
    }
}