<?php

namespace Asnec\Referentiels\App\Models;

use Asnec\Users\App\Models\User;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class Tiers extends Model
{
    use HasFactory, SoftDeletes;

    protected $guarded = [];

    protected $casts = [
        'actif' => 'boolean',
        'date_premier_contact' => 'date',
        'date_derniere_action' => 'date'
    ];

    protected static function boot()
    {
        parent::boot();
        
        static::creating(function ($model) {
            $model->code_tiers = self::generateCode($model->type);
        });
    }

    public static function generateCode($type)
    {
        $prefix = match($type) {
            'CLIENT' => 'CLI',
            'PROSPECT' => 'PRO',
            'FOURNISSEUR' => 'FOU',
            default => 'TIE'
        };
        
        $lastTiers = self::withTrashed()
            ->where('type', $type)
            ->orderBy('id', 'desc')
            ->first();
        
        $nextNumber = $lastTiers ? $lastTiers->id + 1 : 1;
        
        return $prefix . str_pad($nextNumber, 5, '0', STR_PAD_LEFT);
    }

    public function created_by(): \Illuminate\Database\Eloquent\Relations\BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function updated_by(): \Illuminate\Database\Eloquent\Relations\BelongsTo
    {
        return $this->belongsTo(User::class, 'updated_by');
    }

    public function scopeActifs($query)
    {
        return $query->where('actif', true);
    }

    public function scopeByType($query, $type)
    {
        return $query->where('type', $type);
    }

    public function scopeByTypePersonne($query, $typePersonne)
    {
        return $query->where('type_personne', $typePersonne);
    }

    public function scopeByStatut($query, $statut)
    {
        return $query->where('statut', $statut);
    }

    public function scopeClients($query)
    {
        return $query->where('type', 'CLIENT');
    }

    public function scopeProspects($query)
    {
        return $query->where('type', 'PROSPECT');
    }

    public function scopeFournisseurs($query)
    {
        return $query->where('type', 'FOURNISSEUR');
    }
}