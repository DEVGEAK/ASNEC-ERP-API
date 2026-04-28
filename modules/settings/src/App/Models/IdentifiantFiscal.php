<?php

namespace Asnec\Settings\App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class IdentifiantFiscal extends Model
{
    use HasFactory;

    protected $table = 'identifiants_fiscaux';

    protected $fillable = [
        'entreprise_id',
        'type_identifiant',
        'numero',
        'organisme_emetteur',
        'date_delivrance',
        'date_expiration',
    ];

    protected $casts = [
        'date_delivrance' => 'date',
        'date_expiration' => 'date',
        'created_at' => 'datetime',
        'updated_at' => 'datetime',
    ];

    public function entreprise()
    {
        return $this->belongsTo(Entreprise::class, 'entreprise_id');
    }
}
