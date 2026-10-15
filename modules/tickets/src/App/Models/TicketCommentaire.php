<?php

namespace Asnec\Tickets\App\Models;

use Asnec\Users\App\Models\User;
use Illuminate\Database\Eloquent\Model;

class TicketCommentaire extends Model
{
    protected $table = 'ticket_commentaires';

    protected $fillable = ['ticket_id', 'auteur_id', 'parent_id', 'contenu', 'type'];

    public function auteur()
    {
        return $this->belongsTo(User::class, 'auteur_id');
    }

    public function ticket()
    {
        return $this->belongsTo(Ticket::class, 'ticket_id');
    }

    public function parent()
    {
        return $this->belongsTo(TicketCommentaire::class, 'parent_id');
    }
}
