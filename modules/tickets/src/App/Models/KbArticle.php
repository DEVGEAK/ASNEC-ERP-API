<?php

namespace Asnec\Tickets\App\Models;

use Asnec\Users\App\Models\User;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class KbArticle extends Model
{
    use SoftDeletes;

    protected $table = 'ticket_kb_articles';

    protected $guarded = [];

    protected $casts = [
        'vues'    => 'integer',
        'utilite' => 'integer',
    ];

    public function categorie()
    {
        return $this->belongsTo(KbCategorie::class, 'categorie_id');
    }

    public function auteur()
    {
        return $this->belongsTo(User::class, 'auteur_id');
    }
}
