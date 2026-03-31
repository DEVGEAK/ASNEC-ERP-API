<?php

namespace Asnec\Tenants\App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * Abonnement d'un tenant a un plan.
 */
class TenantSubscription extends Model
{
    protected $connection = 'master';

    protected $table = 'tenant_subscriptions';

    protected $guarded = [];

    protected $casts = [
        'is_active'     => 'boolean',
        'starts_at'     => 'datetime',
        'ends_at'       => 'datetime',
        'trial_ends_at' => 'datetime',
        'auto_renew'    => 'boolean',
        'metadata'      => 'array',
    ];

    public function tenant(): BelongsTo
    {
        return $this->belongsTo(Tenant::class, 'tenant_id');
    }

    public function plan(): BelongsTo
    {
        return $this->belongsTo(Plan::class, 'plan_id');
    }

    public function licenses(): HasMany
    {
        return $this->hasMany(License::class, 'subscription_id');
    }
}
