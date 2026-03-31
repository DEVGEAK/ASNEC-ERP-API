<?php

namespace Asnec\Tenants\App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * Catalogue des offres commerciales.
 */
class Plan extends Model
{
    protected $connection = 'master';

    protected $table = 'plans';

    protected $guarded = [];

    protected $casts = [
        'price'               => 'decimal:2',
        'max_visible_modules' => 'integer',
        'max_users'           => 'integer',
        'features'            => 'array',
        'is_active'           => 'boolean',
        'sort_order'          => 'integer',
    ];

    public function subscriptions(): HasMany
    {
        return $this->hasMany(TenantSubscription::class, 'plan_id');
    }

    public function licenses(): HasMany
    {
        return $this->hasMany(License::class, 'plan_id');
    }
}
