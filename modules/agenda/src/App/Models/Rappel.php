<?php

namespace Asnec\Agenda\App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Rappel extends Model
{
    use HasFactory;

    protected $table = 'rappels';

    protected $fillable = [
        'evenement_agenda_id',
        'type',
        'minutes_avant',
        'date_envoi_prevue',
        'envoye',
        'date_envoi',
        'destinataires',
        'message',
    ];

    protected $casts = [
        'date_envoi_prevue' => 'datetime',
        'date_envoi' => 'datetime',
        'envoye' => 'boolean',
        'destinataires' => 'array',
    ];

    /**
     * Relation vers l'événement
     */
    public function evenement(): BelongsTo
    {
        return $this->belongsTo(EvenementAgenda::class, 'evenement_agenda_id');
    }

    /**
     * Scope pour les rappels non envoyés
     */
    public function scopeNonEnvoyes($query)
    {
        return $query->where('envoye', false);
    }

    /**
     * Scope pour les rappels à envoyer maintenant
     */
    public function scopeAEnvoyer($query)
    {
        return $query->nonEnvoyes()
                     ->where('date_envoi_prevue', '<=', now());
    }

    /**
     * Marquer comme envoyé
     */
    public function marquerEnvoye(): void
    {
        $this->update([
            'envoye' => true,
            'date_envoi' => now(),
        ]);
    }
}

