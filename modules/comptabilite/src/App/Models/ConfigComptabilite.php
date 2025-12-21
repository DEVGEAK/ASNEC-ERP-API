<?php

namespace Asnec\Comptabilite\App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class ConfigComptabilite extends Model
{
    use HasFactory;

    protected $table = 'config_comptabilite';

    protected $fillable = [
        'envoie_email_auto',
    ];

    protected $casts = [
        'envoie_email_auto' => 'boolean',
    ];
}
