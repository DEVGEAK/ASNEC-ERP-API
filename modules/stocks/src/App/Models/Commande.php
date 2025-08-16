<?php

namespace Asnec\Stocks\App\Models;

use Asnec\Referentiels\App\Models\Tiers;
use Asnec\Users\App\Models\User;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class Commande extends Model
{
    use HasFactory, SoftDeletes;

    protected $table = 'commandes';

    protected $guarded = [];

    protected static function boot()
    {
        parent::boot();

        static::creating(function ($model) {
            $model->ref_commande = self::generateReference();
        });
    }

    public static function generateReference()
    {
        $prefix = 'CMD';
        $year = date('Y');
        $lastCommande = self::where('ref_commande', 'like', "$prefix-$year-%")
            ->orderBy('id', 'desc')
            ->first();

        if ($lastCommande) {
            $lastNumber = (int) substr($lastCommande->ref_commande, -3);
            $nextNumber = $lastNumber + 1;
        } else {
            $nextNumber = 1;
        }

        return $prefix . '-' . $year . '-' . str_pad($nextNumber, 3, '0', STR_PAD_LEFT);
    }

    protected $casts = [
        'date_commande' => 'date',
        'montant_total' => 'decimal:2',
    ];

    public function expressionBesoin(): \Illuminate\Database\Eloquent\Relations\BelongsTo
    {
        return $this->belongsTo(ExpressionBesoin::class, 'expression_besoin_id');
    }

    public function fournisseur(): \Illuminate\Database\Eloquent\Relations\BelongsTo
    {
        return $this->belongsTo(Tiers::class, 'fournisseur_id');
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
        return $this->hasMany(CommandeArticle::class, 'commande_id');
    }

    public function scopeByStatut($query, $statut)
    {
        return $query->where('statut', $statut);
    }

    public function scopeByFournisseur($query, $fournisseurId)
    {
        return $query->where('fournisseur_id', $fournisseurId);
    }

    public function scopeByExpressionBesoin($query, $expressionBesoinId)
    {
        return $query->where('expression_besoin_id', $expressionBesoinId);
    }

    public function scopeEnAttente($query)
    {
        return $query->where('statut', 'EN_ATTENTE');
    }

    public function scopeConfirmees($query)
    {
        return $query->where('statut', 'CONFIRMEE');
    }

    public function scopeLivrees($query)
    {
        return $query->whereIn('statut', ['LIVREE_PARTIELLE', 'LIVREE']);
    }

    public function scopeAnnulees($query)
    {
        return $query->where('statut', 'ANNULEE');
    }

    public function isModifiable(): bool
    {
        return in_array($this->statut, ['EN_ATTENTE']);
    }

    public function canBeConfirmed(): bool
    {
        return $this->statut === 'EN_ATTENTE' && $this->articles()->count() > 0;
    }

    public function canBeDelivered(): bool
    {
        return in_array($this->statut, ['CONFIRMEE', 'LIVREE_PARTIELLE']);
    }

    public function canBeCancelled(): bool
    {
        return in_array($this->statut, ['EN_ATTENTE', 'CONFIRMEE']);
    }

    public function isCompletelyDelivered(): bool
    {
        return $this->articles()->where('quantite_recu', '<', \Illuminate\Support\Facades\DB::raw('quantite_commandee'))->count() === 0;
    }

    public function isPartiallyDelivered(): bool
    {
        return $this->articles()->where('quantite_recu', '>', 0)->count() > 0 && !$this->isCompletelyDelivered();
    }

    public function calculateMontantTotal(): void
    {
        $montantTotal = $this->articles()->get()->sum(function ($article) {
            return $article->quantite_commandee * ($article->prix_unitaire ?? 0);
        });

        $this->update(['montant_total' => $montantTotal]);
    }
}
