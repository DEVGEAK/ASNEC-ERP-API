<?php

namespace Asnec\Tenants\App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * Modele central d'un tenant SaaS.
 *
 * Toutes les tables de gouvernance du module tenants vivent sur la base `master`.
 * Ce modele ne doit donc jamais basculer sur la connexion metier du client.
 */
class Tenant extends Model
{
    /**
     * Ancre permanente sur la DB master.
     */
    protected $connection = 'master';

    protected $table = 'tenants';

    protected $guarded = [];

    protected $casts = [
        'db_port'             => 'integer',
        'db_password'         => 'encrypted',
        'trial_ends_at'       => 'datetime',
        'is_active'           => 'boolean',
        'max_visible_modules' => 'integer',
        'suspended_at'        => 'datetime',
        'deactivated_at'      => 'datetime',
    ];

    /**
     * Pays du tenant.
     */
    public function country(): BelongsTo
    {
        return $this->belongsTo(Country::class, 'country_id');
    }

    /**
     * Domaines declares pour le tenant.
     */
    public function domains(): HasMany
    {
        return $this->hasMany(TenantDomain::class, 'tenant_id');
    }

    /**
     * Parametres dynamiques du tenant.
     */
    public function settings(): HasMany
    {
        return $this->hasMany(TenantSetting::class, 'tenant_id');
    }

    /**
     * Historique des abonnements du tenant.
     */
    public function subscriptions(): HasMany
    {
        return $this->hasMany(TenantSubscription::class, 'tenant_id');
    }

    /**
     * Licences attribuees au tenant.
     */
    public function licenses(): HasMany
    {
        return $this->hasMany(License::class, 'tenant_id');
    }

    /**
     * Modules rendus visibles ou utilisables.
     */
    public function modules(): HasMany
    {
        return $this->hasMany(TenantModule::class, 'tenant_id');
    }

    /**
     * Liens de gouvernance avec les utilisateurs.
     */
    public function tenantUsers(): HasMany
    {
        return $this->hasMany(TenantUser::class, 'tenant_id');
    }

    /**
     * Journal d'audit lie au tenant.
     */
    public function auditLogs(): HasMany
    {
        return $this->hasMany(TenantAuditLog::class, 'tenant_id');
    }

    /**
     * Retourne l'abonnement actif le plus recent.
     */
    public function currentSubscription(): ?TenantSubscription
    {
        return $this->subscriptions()
            ->where('is_active', true)
            ->orderByDesc('starts_at')
            ->first();
    }

    /**
     * Retourne la licence active la plus recente.
     */
    public function currentLicense(): ?License
    {
        return $this->licenses()
            ->where('is_active', true)
            ->orderByDesc('starts_at')
            ->first();
    }

    /**
     * Indique si le tenant peut etre exploite.
     */
    public function isOperational(): bool
    {
        return $this->is_active && $this->status === 'active';
    }

    /**
     * Indique si une limite de modules visibles est forcee sur le tenant.
     */
    public function hasCustomVisibleModulesLimit(): bool
    {
        return $this->max_visible_modules !== null;
    }
}
