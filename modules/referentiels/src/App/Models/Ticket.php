<?php

namespace Asnec\Referentiels\App\Models;

use App\Traits\AuthUserTrait;
use Asnec\Users\App\Models\User;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class Ticket extends Model
{
    use HasFactory, SoftDeletes, AuthUserTrait;

    protected $fillable = [
        'numero_ticket',
        'titre',
        'description',
        'type_ticket_id',
        'priorite',
        'urgence',
        'impact',
        'statut',
        'tiers_id',
        'department_id',
        'date_emission',
        'date_ouverture',
        'date_prise_charge',
        'date_resolution',
        'date_fermeture',
        'created_by',
        'updated_by',
        'assigned_to',
        'resolved_by',
        'closed_by'
    ];

    protected $casts = [
        'date_emission' => 'datetime',
        'date_ouverture' => 'datetime',
        'date_prise_charge' => 'datetime',
        'date_resolution' => 'datetime',
        'date_fermeture' => 'datetime',
        'created_at' => 'datetime',
        'updated_at' => 'datetime'
    ];

    // Relations
    public function typeTicket(): \Illuminate\Database\Eloquent\Relations\BelongsTo
    {
        return $this->belongsTo(TypeTicket::class, 'type_ticket_id');
    }

    public function tiers(): \Illuminate\Database\Eloquent\Relations\BelongsTo
    {
        return $this->belongsTo(Tiers::class, 'tiers_id');
    }

    public function department(): \Illuminate\Database\Eloquent\Relations\BelongsTo
    {
        return $this->belongsTo(Department::class, 'department_id');
    }

    public function createdBy(): \Illuminate\Database\Eloquent\Relations\BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function updatedBy(): \Illuminate\Database\Eloquent\Relations\BelongsTo
    {
        return $this->belongsTo(User::class, 'updated_by');
    }

    public function assignedTo(): \Illuminate\Database\Eloquent\Relations\BelongsTo
    {
        return $this->belongsTo(User::class, 'assigned_to');
    }

    public function resolvedBy(): \Illuminate\Database\Eloquent\Relations\BelongsTo
    {
        return $this->belongsTo(User::class, 'resolved_by');
    }

    public function closedBy(): \Illuminate\Database\Eloquent\Relations\BelongsTo
    {
        return $this->belongsTo(User::class, 'closed_by');
    }

    // Scopes
    public function scopeByStatut($query, string $statut)
    {
        return $query->where('statut', $statut);
    }

    public function scopeByPriorite($query, string $priorite)
    {
        return $query->where('priorite', $priorite);
    }

    public function scopeByTypeTicket($query, int $typeTicketId)
    {
        return $query->where('type_ticket_id', $typeTicketId);
    }

    public function scopeByDepartment($query, int $departmentId)
    {
        return $query->where('department_id', $departmentId);
    }

    public function scopeByTiers($query, int $tiersId)
    {
        return $query->where('tiers_id', $tiersId);
    }

    public function scopeAssignedTo($query, int $userId)
    {
        return $query->where('assigned_to', $userId);
    }

    public function scopeCreatedBy($query, int $userId)
    {
        return $query->where('created_by', $userId);
    }

    public function scopeOuverts($query)
    {
        return $query->whereIn('statut', ['nouveau', 'ouvert', 'en_cours', 'en_attente']);
    }

    public function scopeFermes($query)
    {
        return $query->whereIn('statut', ['resolu', 'ferme', 'annule']);
    }

    // Méthodes utilitaires
    public function isModifiable(): bool
    {
        return !in_array($this->statut, ['ferme', 'annule']);
    }

    public function canBeAssigned(): bool
    {
        return in_array($this->statut, ['nouveau', 'ouvert']);
    }

    public function canBeTakenInCharge(): bool
    {
        return in_array($this->statut, ['nouveau', 'ouvert']) && $this->assigned_to;
    }

    public function canBeResolved(): bool
    {
        return in_array($this->statut, ['en_cours', 'en_attente']);
    }

    public function canBeClosed(): bool
    {
        return $this->statut === 'resolu';
    }

    public function canBeCancelled(): bool
    {
        return !in_array($this->statut, ['ferme', 'annule']);
    }

    // Génération automatique du numéro de ticket
    public static function generateNumeroTicket(): string
    {
        $year = date('Y');
        $prefix = "TKT-{$year}-";

        // Compter le nombre de tickets de l'année
        $count = self::where('numero_ticket', 'LIKE', $prefix . '%')->count() + 1;

        return $prefix . str_pad($count, 6, '0', STR_PAD_LEFT);
    }

    // Event handlers
    protected static function boot()
    {
        parent::boot();

        static::creating(function ($ticket) {
            if (empty($ticket->numero_ticket)) {
                $ticket->numero_ticket = self::generateNumeroTicket();
            }
            if (empty($ticket->date_emission)) {
                $ticket->date_emission = now();
            }
        });
    }

    // Getters pour les priorités et statuts
    public static function getPriorites(): array
    {
        return [
            'critique' => 'Critique',
            'haute' => 'Haute',
            'moyenne' => 'Moyenne',
            'basse' => 'Basse'
        ];
    }

    public static function getStatuts(): array
    {
        return [
            'nouveau' => 'Nouveau',
            'ouvert' => 'Ouvert',
            'en_cours' => 'En cours',
            'en_attente' => 'En attente',
            'resolu' => 'Résolu',
            'ferme' => 'Fermé',
            'annule' => 'Annulé'
        ];
    }

    public function getPrioriteLabel(): string
    {
        return self::getPriorites()[$this->priorite] ?? $this->priorite;
    }

    public function getStatutLabel(): string
    {
        return self::getStatuts()[$this->statut] ?? $this->statut;
    }
}