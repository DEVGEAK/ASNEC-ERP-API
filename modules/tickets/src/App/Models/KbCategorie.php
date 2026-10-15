<?php

namespace Asnec\Tickets\App\Models;

use Illuminate\Database\Eloquent\Model;

class KbCategorie extends Model
{
    protected $table = 'ticket_kb_categories';

    protected $guarded = [];

    public function articles()
    {
        return $this->hasMany(KbArticle::class, 'categorie_id');
    }
}
