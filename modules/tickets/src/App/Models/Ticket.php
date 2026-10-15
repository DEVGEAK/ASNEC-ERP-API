<?php

namespace Asnec\Tickets\App\Models;

use Asnec\Base\App\Models\Equipe;
use Asnec\Crm\App\Models\Tiers;
use Asnec\Projet\App\Models\Projet;
use Asnec\Users\App\Models\User;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class Ticket extends Model
{
    use SoftDeletes;

    protected $table = 'tickets';

    protected $fillable = [
        'ref', 'titre', 'description',
        'statut', 'priorite',
        'categorie_id', 'tiers_id', 'projet_id', 'equipe_id',
        'cree_par', 'assigne_a',
        'date_echeance', 'date_resolution', 'temps_passe',
    ];

    protected $casts = [
        'date_echeance'   => 'datetime',
        'date_resolution' => 'datetime',
        'temps_passe'     => 'integer',
    ];

    // ── Relations ─────────────────────────────────────────────────────────────

    public function tiers()
    {
        return $this->belongsTo(Tiers::class, 'tiers_id');
    }

    public function projet()
    {
        return $this->belongsTo(Projet::class, 'projet_id');
    }

    public function categorie()
    {
        return $this->belongsTo(TicketCategorie::class, 'categorie_id');
    }

    public function createur()
    {
        return $this->belongsTo(User::class, 'cree_par');
    }

    public function agent()
    {
        return $this->belongsTo(User::class, 'assigne_a');
    }

    public function equipe()
    {
        return $this->belongsTo(Equipe::class, 'equipe_id');
    }

    public function commentaires()
    {
        return $this->hasMany(TicketCommentaire::class, 'ticket_id')->orderBy('created_at');
    }

    public function historique()
    {
        return $this->hasMany(TicketHistorique::class, 'ticket_id')->orderBy('created_at');
    }

    public function documents()
    {
        return $this->belongsToMany(Document::class, 'ticket_documents', 'ticket_id', 'document_id')
                    ->withTimestamps();
    }
}
