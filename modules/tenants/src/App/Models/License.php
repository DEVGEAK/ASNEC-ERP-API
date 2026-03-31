<?php

namespace Asnec\Tenants\App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * Licence attribuee a un tenant.
 */
class License extends Model
{
    protected $connection = 'master';

    protected $table = 'licenses';

    protected $guarded = [];

    protected $casts = [
        'is_active'           => 'boolean',
        'max_visible_modules' => 'integer',
        'issued_at'           => 'datetime',
        'starts_at'           => 'datetime',
        'expires_at'          => 'datetime',
        'last_validated_at'   => 'datetime',
        'constraints'         => 'array',
    ];

    public function tenant(): BelongsTo
    {
        return $this->belongsTo(Tenant::class, 'tenant_id');
    }

    public function plan(): BelongsTo
    {
        return $this->belongsTo(Plan::class, 'plan_id');
    }

    public function subscription(): BelongsTo
    {
        return $this->belongsTo(TenantSubscription::class, 'subscription_id');
    }

    public function modules(): HasMany
    {
        return $this->hasMany(TenantModule::class, 'license_id');
    }
}
