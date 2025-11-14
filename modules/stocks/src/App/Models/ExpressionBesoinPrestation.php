<?php

namespace Asnec\Stocks\App\Models;

use Asnec\Referentiels\App\Models\Prestation;
use Asnec\Users\App\Models\User;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class ExpressionBesoinPrestation extends Model
{
    use HasFactory;

    protected $table = 'expression_besoin_prestation';

    protected $fillable = [
        'expression_besoin_id',
        'prestation_id',
        'quantite_demandee',
        'quantite_approuvee',
        'quantite_livree',
        'unite_mesure',
        'justification',
        'statut',
        'commentaire_approbation',
        'approbateur_id'
    ];

    protected $casts = [
        'quantite_demandee' => 'decimal:2',
        'quantite_approuvee' => 'decimal:2',
        'quantite_livree' => 'decimal:2',
    ];

    public function expressionBesoin(): \Illuminate\Database\Eloquent\Relations\BelongsTo
    {
        return $this->belongsTo(ExpressionBesoin::class, 'expression_besoin_id');
    }

    public function prestation(): \Illuminate\Database\Eloquent\Relations\BelongsTo
    {
        return $this->belongsTo(Prestation::class, 'prestation_id');
    }

    public function approbateur(): \Illuminate\Database\Eloquent\Relations\BelongsTo
    {
        return $this->belongsTo(User::class, 'approbateur_id');
    }

    public function scopeEnAttente($query)
    {
        return $query->where('statut', 'EN_ATTENTE');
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

    public function isCompletelyDelivered(): bool
    {
        return $this->quantite_livree >= $this->quantite_approuvee;
    }

    public function isPartiallyDelivered(): bool
    {
        return $this->quantite_livree > 0 && $this->quantite_livree < $this->quantite_approuvee;
    }

    public function getRemainingQuantity(): float
    {
        return max(0, $this->quantite_approuvee - $this->quantite_livree);
    }

    public function updateDeliveryStatus(): void
    {
        if ($this->isCompletelyDelivered()) {
            $this->update(['statut' => 'SATISFAITE']);
        } elseif ($this->isPartiallyDelivered()) {
            $this->update(['statut' => 'PARTIELLEMENT_SATISFAITE']);
        }
    }
}