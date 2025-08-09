<?php

namespace Asnec\Budgetaire\App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class Article extends Model
{
    use HasFactory, SoftDeletes;

    protected $table = "articles";

    protected $guarded = [];

    public function chapitre()
    {
        return $this->belongsTo(Chapitre::class);
    }

    public function paragraphes()
    {
        return $this->hasMany(Paragraphe::class);
    }
}
