<?php

namespace Asnec\Budgetaire\App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class Paragraphe extends Model
{
    use HasFactory, SoftDeletes;

    protected $table = "paragraphes";

    protected $guarded = [];

    public function article()
    {
        return $this->belongsTo(Article::class);
    }

    public function ligne_budgetaires()
    {
        return $this->hasMany(LigneBudgetaire::class);
    }
}
