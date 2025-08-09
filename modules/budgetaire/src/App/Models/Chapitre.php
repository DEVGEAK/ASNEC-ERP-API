<?php

namespace Asnec\Budgetaire\App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class Chapitre extends Model
{
    use HasFactory, SoftDeletes;

    protected $table = "chapitres";

    protected $guarded = [];

    public function titre()
    {
        return $this->belongsTo(Titre::class);
    }

    public function articles()
    {
        return $this->hasMany(Article::class);
    }
}
