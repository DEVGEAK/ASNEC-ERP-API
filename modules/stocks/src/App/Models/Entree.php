<?php

namespace Asnec\Stocks\App\Models;

use Asnec\Referentiels\App\Models\Department;
use Asnec\Crm\App\Models\Tiers;
use Asnec\Users\App\Models\User;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class Entree extends Model
{
    use HasFactory, SoftDeletes;

    protected $guarded = [];
    
    // Assurer que les timestamps sont activés
    public $timestamps = true;

    protected static function boot()
    {
        parent::boot();
        
        static::creating(function ($model) {
            $model->code_entree = self::generateCode();
        });
    }

    public static function generateCode()
    {
        $prefix = 'ENT';
        $lastEntree = self::withTrashed()->orderBy('id', 'desc')->first();
        $nextNumber = $lastEntree ? $lastEntree->id + 1 : 1;
        
        return $prefix . str_pad($nextNumber, 6, '0', STR_PAD_LEFT);
    }

    protected $casts = [
        'date_entree' => 'date',
        'montant_total' => 'decimal:2',
        'validated_at' => 'datetime',
    ];

    public function entrepot(): \Illuminate\Database\Eloquent\Relations\BelongsTo
    {
        return $this->belongsTo(Department::class, 'entrepot_id');
    }

    public function fournisseur(): \Illuminate\Database\Eloquent\Relations\BelongsTo
    {
        return $this->belongsTo(Tiers::class, 'fournisseur_id');
    }

    public function created_by(): \Illuminate\Database\Eloquent\Relations\BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }


    public function commande(): \Illuminate\Database\Eloquent\Relations\BelongsTo
    {
        return $this->belongsTo(\Asnec\Stocks\App\Models\Commande::class, 'commande_id');
    }

    public function articles(): \Illuminate\Database\Eloquent\Relations\HasMany
    {
        return $this->hasMany(EntreeArticle::class, 'entree_id');
    }

    public function lots(): \Illuminate\Database\Eloquent\Relations\HasMany
    {
        return $this->hasMany(LotArticle::class, 'entree_id');
    }

    public function scopeByType($query, $type)
    {
        return $query->where('type_entree', $type);
    }

    public function scopeByStatut($query, $statut)
    {
        return $query->where('statut', $statut);
    }

    public function scopeByEntrepot($query, $entrepotId)
    {
        return $query->where('entrepot_id', $entrepotId);
    }

    public function scopeByFournisseur($query, $fournisseurId)
    {
        return $query->where('fournisseur_id', $fournisseurId);
    }

    public function scopeValidees($query)
    {
        return $query->where('statut', 'VALIDEE');
    }

    public function scopeBrouillons($query)
    {
        return $query->where('statut', 'BROUILLON');
    }
}