<?php

namespace Asnec\Crm\App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class HistoriqueOpportunite extends Model
{
    use HasFactory;

    protected $table = 'historique_opportunites';

    protected $fillable = [
        'opportunite_id',
        'user_id',
        'action',
        'champ_modifie',
        'ancienne_valeur',
        'nouvelle_valeur',
        'details',
    ];

    protected $casts = [
        'details' => 'array',
    ];

    /**
     * Relation avec l'opportunité
     */
    public function opportunite(): BelongsTo
    {
        return $this->belongsTo(Opportunite::class, 'opportunite_id');
    }

    /**
     * Relation avec l'utilisateur qui a effectué l'action
     */
    public function user(): BelongsTo
    {
        return $this->belongsTo(\Asnec\Users\App\Models\User::class, 'user_id');
    }

    /**
     * Logger une action
     */
    public static function log(int $opportuniteId, string $action, ?string $champModifie = null, $ancienneValeur = null, $nouvelleValeur = null, ?array $details = null): void
    {
        self::create([
            'opportunite_id' => $opportuniteId,
            'user_id' => auth()->id(),
            'action' => $action,
            'champ_modifie' => $champModifie,
            'ancienne_valeur' => $ancienneValeur,
            'nouvelle_valeur' => $nouvelleValeur,
            'details' => $details,
        ]);
    }
}

