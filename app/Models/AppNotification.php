<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\MorphTo;

class AppNotification extends Model
{
    protected $table = 'app_notifications';

    protected $fillable = [
        'user_id',
        'module',
        'type',
        'titre',
        'message',
        'action_url',
        'icon',
        'icon_color',
        'reference_id',
        'reference_type',
        'reference_label',
        'lu',
        'lu_at',
    ];

    protected $casts = [
        'lu'     => 'boolean',
        'lu_at'  => 'datetime',
    ];

    // ─── Relations ───────────────────────────────────────────────

    public function user(): BelongsTo
    {
        return $this->belongsTo(\Asnec\Users\App\Models\User::class, 'user_id');
    }

    /**
     * Entité source polymorphique (ActiviteCrm, SuiviRelanceTiers, etc.)
     */
    public function reference(): MorphTo
    {
        return $this->morphTo();
    }

    // ─── Scopes ──────────────────────────────────────────────────

    public function scopeNonLues($query)
    {
        return $query->where('lu', false);
    }

    public function scopeLues($query)
    {
        return $query->where('lu', true);
    }

    public function scopePourUser($query, int $userId)
    {
        return $query->where('user_id', $userId);
    }

    public function scopeParModule($query, string $module)
    {
        return $query->where('module', $module);
    }

    public function scopeParType($query, string $type)
    {
        return $query->where('type', $type);
    }

    // ─── Helpers ─────────────────────────────────────────────────

    public function marquerLu(): void
    {
        $this->update(['lu' => true, 'lu_at' => now()]);
    }
}
