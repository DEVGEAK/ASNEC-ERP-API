<?php

namespace Asnec\Tenants\App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Domaine rattache a un tenant.
 */
class TenantDomain extends Model
{
    protected $connection = 'master';

    protected $table = 'tenant_domains';

    protected $guarded = [];

    protected $casts = [
        'is_primary'  => 'boolean',
        'is_active'   => 'boolean',
        'verified_at' => 'datetime',
    ];

    public function tenant(): BelongsTo
    {
        return $this->belongsTo(Tenant::class, 'tenant_id');
    }
}
