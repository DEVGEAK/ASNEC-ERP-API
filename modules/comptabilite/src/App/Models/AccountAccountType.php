<?php

namespace Asnec\Comptabilite\App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class AccountAccountType extends Model
{
    use HasFactory;

    /**
     * The table associated with the model.
     *
     * @var string
     */
    protected $table = 'account_account_type';

    /**
     * The attributes that are mass assignable.
     *
     * @var array<int, string>
     */
    protected $fillable = [
        'name',
        'type',
        'internal_group',
        'include_initial_balance',
        'closing_type',
        'note',
        'create_uid',
        'create_date',
        'write_uid',
        'write_date',
    ];

    /**
     * The attributes that should be cast.
     *
     * @var array<string, string>
     */
    protected $casts = [
        'include_initial_balance' => 'boolean',
        'create_date' => 'datetime',
        'write_date' => 'datetime',
        'created_at' => 'datetime',
        'updated_at' => 'datetime',
    ];

    /**
     * Relation avec l'utilisateur créateur
     */
    public function createUser()
    {
        return $this->belongsTo(\App\Models\User::class, 'create_uid');
    }

    /**
     * Relation avec l'utilisateur modificateur
     */
    public function writeUser()
    {
        return $this->belongsTo(\App\Models\User::class, 'write_uid');
    }
}

