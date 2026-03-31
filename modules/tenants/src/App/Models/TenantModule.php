<?php

namespace Asnec\Tenants\App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Etat d'exposition d'un module pour un tenant.
 */
class TenantModule extends Model
{
    protected $connection = 'master';

    protected $table = 'tenant_modules';

    protected $guarded = [];

    protected $casts = [
        'is_visible'    => 'boolean',
        'is_enabled'    => 'boolean',
        'activated_at'  => 'datetime',
        'deactivated_at'=> 'datetime',
        'last_synced_at'=> 'datetime',
        'metadata'      => 'array',
    ];

    public function tenant(): BelongsTo
    {
        return $this->belongsTo(Tenant::class, 'tenant_id');
    }

    public function license(): BelongsTo
    {
        return $this->belongsTo(License::class, 'license_id');
    }
}
