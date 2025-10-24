<?php

namespace Asnec\Crm\App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Asnec\Users\app\Models\User;

class HistoriqueLead extends Model
{
    protected $table = 'historique_leads';

    protected $fillable = [
        'lead_id',
        'user_id',
        'action_type',
        'entity_type',
        'entity_id',
        'description',
        'metadata',
    ];

    protected $casts = [
        'metadata' => 'array',
        'created_at' => 'datetime',
        'updated_at' => 'datetime',
    ];

    /**
     * Relation vers le lead
     */
    public function lead(): BelongsTo
    {
        return $this->belongsTo(Lead::class);
    }

    /**
     * Relation vers l'utilisateur
     */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /**
     * Créer une entrée d'historique
     */
    public static function log(int $leadId, string $actionType, string $description, array $metadata = []): void
    {
        self::create([
            'lead_id' => $leadId,
            'user_id' => auth()->id(),
            'action_type' => $actionType,
            'entity_type' => $metadata['entity_type'] ?? null,
            'entity_id' => $metadata['entity_id'] ?? null,
            'description' => $description,
            'metadata' => $metadata,
        ]);
    }
}
