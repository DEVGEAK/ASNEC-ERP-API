<?php

namespace Asnec\Stocks\App\Models;

use Asnec\Referentiels\App\Models\Prestation;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class CommandePrestation extends Model
{
    use HasFactory;

    protected $table = 'commande_prestations';

    protected $fillable = [
        'commande_id',
        'prestation_id',
        'quantite_commandee',
        'quantite_recu',
        'prix_unitaire',
        'unite_mesure',
        'livraison_partielle'
    ];

    protected $casts = [
        'quantite_commandee' => 'decimal:2',
        'quantite_recu' => 'decimal:2',
        'prix_unitaire' => 'decimal:2',
        'livraison_partielle' => 'boolean',
    ];

    public function commande(): \Illuminate\Database\Eloquent\Relations\BelongsTo
    {
        return $this->belongsTo(Commande::class, 'commande_id');
    }

    public function prestation(): \Illuminate\Database\Eloquent\Relations\BelongsTo
    {
        return $this->belongsTo(Prestation::class, 'prestation_id');
    }

    public function isCompletelyReceived(): bool
    {
        return $this->quantite_recu >= $this->quantite_commandee;
    }

    public function isPartiallyReceived(): bool
    {
        return $this->quantite_recu > 0 && $this->quantite_recu < $this->quantite_commandee;
    }

    public function getRemainingQuantity(): float
    {
        return max(0, $this->quantite_commandee - $this->quantite_recu);
    }

    public function getMontantTotal(): float
    {
        return $this->quantite_commandee * ($this->prix_unitaire ?? 0);
    }

    public function getMontantRecu(): float
    {
        return $this->quantite_recu * ($this->prix_unitaire ?? 0);
    }

    public function updateLivraisonStatus(): void
    {
        $this->update([
            'livraison_partielle' => $this->isPartiallyReceived()
        ]);
    }
}