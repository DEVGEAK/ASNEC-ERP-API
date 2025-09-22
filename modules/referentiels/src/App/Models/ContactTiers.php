<?php

namespace Asnec\Referentiels\App\Models;

use Asnec\Users\App\Models\User;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class ContactTiers extends Model
{
    use HasFactory;

    protected $table = 'contact_tiers';

    protected $guarded = [];

    protected $casts = [
        'contact_principal' => 'boolean',
    ];

    /**
     * Relation avec le tiers
     */
    public function tiers(): \Illuminate\Database\Eloquent\Relations\BelongsTo
    {
        return $this->belongsTo(Tiers::class, 'tiers_id');
    }

    /**
     * Relation avec l'utilisateur qui a créé
     */
    public function created_by(): \Illuminate\Database\Eloquent\Relations\BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    /**
     * Relation avec l'utilisateur qui a modifié
     */
    public function updated_by(): \Illuminate\Database\Eloquent\Relations\BelongsTo
    {
        return $this->belongsTo(User::class, 'updated_by');
    }

    /**
     * Scope pour récupérer les contacts principaux
     */
    public function scopePrincipal($query)
    {
        return $query->where('contact_principal', true);
    }

    /**
     * Scope pour récupérer les contacts d'un tiers
     */
    public function scopeByTiers($query, $tiersId)
    {
        return $query->where('tiers_id', $tiersId);
    }

    /**
     * Obtenir le nom complet avec fonction
     */
    public function getNomCompletAttribute(): string
    {
        if ($this->fonction) {
            return "{$this->nom} ({$this->fonction})";
        }
        return $this->nom;
    }

    /**
     * Vérifier si c'est le contact principal
     */
    public function getIsPrincipalAttribute(): bool
    {
        return $this->contact_principal;
    }

    /**
     * Formater le téléphone pour l'affichage
     */
    public function getTelephoneFormateAttribute(): ?string
    {
        if (!$this->telephone) {
            return null;
        }

        // Format simple pour l'affichage
        $phone = preg_replace('/[^0-9+]/', '', $this->telephone);

        if (strlen($phone) === 10 && !str_starts_with($phone, '+')) {
            // Format français : 0X XX XX XX XX
            return substr($phone, 0, 2) . ' ' .
                   substr($phone, 2, 2) . ' ' .
                   substr($phone, 4, 2) . ' ' .
                   substr($phone, 6, 2) . ' ' .
                   substr($phone, 8, 2);
        }

        return $this->telephone;
    }

    /**
     * Boot method pour gérer le contact principal unique
     */
    protected static function boot()
    {
        parent::boot();

        // Avant la création, vérifier si c'est un contact principal
        static::creating(function ($contact) {
            if ($contact->contact_principal) {
                // Désactiver les autres contacts principaux pour ce tiers
                static::where('tiers_id', $contact->tiers_id)
                      ->where('contact_principal', true)
                      ->update(['contact_principal' => false]);
            }
        });

        // Avant la mise à jour
        static::updating(function ($contact) {
            if ($contact->contact_principal && $contact->isDirty('contact_principal')) {
                // Désactiver les autres contacts principaux pour ce tiers
                static::where('tiers_id', $contact->tiers_id)
                      ->where('id', '!=', $contact->id)
                      ->where('contact_principal', true)
                      ->update(['contact_principal' => false]);
            }
        });
    }
}