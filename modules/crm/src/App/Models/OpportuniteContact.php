<?php

namespace Asnec\Crm\App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class OpportuniteContact extends Model
{
    use HasFactory;

    protected $table = 'opportunite_contacts';

    protected $fillable = [
        'opportunite_id',
        'nom',
        'prenom',
        'email',
        'telephone',
        'fonction',
        'principal',
        'created_by',
        'updated_by',
    ];

    protected $casts = [
        'principal' => 'boolean',
        'created_at' => 'datetime',
        'updated_at' => 'datetime',
    ];

    /**
     * Get the opportunite that owns the contact
     */
    public function opportunite()
    {
        return $this->belongsTo(Opportunite::class);
    }

    /**
     * Get the user who created the contact
     */
    public function creator()
    {
        return $this->belongsTo(\App\Models\User::class, 'created_by');
    }

    /**
     * Get the user who last updated the contact
     */
    public function updater()
    {
        return $this->belongsTo(\App\Models\User::class, 'updated_by');
    }

    /**
     * Scope to get principal contacts
     */
    public function scopePrincipal($query)
    {
        return $query->where('principal', true);
    }

    /**
     * Set this contact as principal and unset others
     */
    public function setPrincipal()
    {
        // Unset all other principal contacts for this opportunite
        static::where('opportunite_id', $this->opportunite_id)
            ->where('id', '!=', $this->id)
            ->update(['principal' => false]);

        // Set this contact as principal
        $this->update(['principal' => true]);
    }
}

