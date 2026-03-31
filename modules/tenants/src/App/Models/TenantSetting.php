<?php

namespace Asnec\Tenants\App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Parametre dynamique de tenant.
 */
class TenantSetting extends Model
{
    protected $connection = 'master';

    protected $table = 'tenant_settings';

    protected $guarded = [];

    protected $casts = [
        'value'        => 'array',
        'is_public'    => 'boolean',
        'is_encrypted' => 'boolean',
        'is_active'    => 'boolean',
    ];

    public function tenant(): BelongsTo
    {
        return $this->belongsTo(Tenant::class, 'tenant_id');
    }
}
