<?php

namespace Asnec\Tenants\App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Rattachement d'un utilisateur a la gouvernance d'un tenant.
 */
class TenantUser extends Model
{
    protected $connection = 'master';

    protected $table = 'tenant_users';

    protected $guarded = [];

    protected $casts = [
        'is_owner'       => 'boolean',
        'is_active'      => 'boolean',
        'invited_at'     => 'datetime',
        'joined_at'      => 'datetime',
        'deactivated_at' => 'datetime',
        'metadata'       => 'array',
    ];

    public function tenant(): BelongsTo
    {
        return $this->belongsTo(Tenant::class, 'tenant_id');
    }
}
