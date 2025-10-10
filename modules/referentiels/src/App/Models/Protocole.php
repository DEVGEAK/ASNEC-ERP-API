<?php

namespace Asnec\Referentiels\App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;

class Protocole extends Model
{
    use HasFactory;

    protected $guarded = [];

    protected $casts = [
        'actif' => 'boolean',
    ];

    /**
     * Relations
     */
    public function sourceProtocole(): BelongsTo
    {
        return $this->belongsTo(SourceProtocole::class, 'source_id');
    }

    public function pathologie(): BelongsTo
    {
        return $this->belongsTo(Pathologie::class, 'pathologie_id');
    }

    public function versionProtocole(): BelongsTo
    {
        return $this->belongsTo(VersionProtocole::class, 'version_protocole_id');
    }

    public function prescriptions(): HasMany
    {
        return $this->hasMany(PrescriptionProtocole::class, 'protocole_id');
    }

    public function medicamentsAlternatifs(): BelongsToMany
    {
        return $this->belongsToMany(
            Prestation::class,
            'alternatif_medicament_protocoles',
            'protocole_id',
            'prestation_id'
        )->withTimestamps();
    }

    public function assistantConsultation(): BelongsTo
    {
        return $this->belongsTo(AssistantConsultation::class, 'assistant_consultation_id');
    }

    public function examens(): HasMany
    {
        return $this->hasMany(ExamenProtocole::class, 'protocole_id');
    }

    public function soins(): HasMany
    {
        return $this->hasMany(SoinProtocole::class, 'protocole_id');
    }

    /**
     * Scopes
     */
    public function scopeActif($query)
    {
        return $query->where('actif', true);
    }

    public function scopeInactif($query)
    {
        return $query->where('actif', false);
    }

    public function scopeSearch($query, $search)
    {
        return $query->where(function ($q) use ($search) {
            $q->where('nom', 'like', "%{$search}%");
        });
    }
}
