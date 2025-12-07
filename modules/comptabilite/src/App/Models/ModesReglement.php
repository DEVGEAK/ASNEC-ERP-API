<?php

namespace Asnec\Comptabilite\App\Models;

use Asnec\Users\App\Models\User;
use Asnec\Comptabilite\App\Models\JournalComptable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class ModesReglement extends Model
{
    use HasFactory, SoftDeletes;

    protected $table = 'modes_reglement';

    protected $guarded = [];

    protected $casts = [
        'delai_encaissement' => 'integer',
        'frais_fixe' => 'decimal:2',
        'frais_commission' => 'decimal:4',
    ];

    protected static function boot()
    {
        parent::boot();

        static::creating(function ($model) {
            $model->code = self::generateCode();
        });
    }

    public static function generateCode()
    {
        $lastMode = self::withTrashed()
            ->orderBy('id', 'desc')
            ->first();

        $nextNumber = $lastMode ? $lastMode->id + 1 : 1;

        return 'MR' . str_pad($nextNumber, 6, '0', STR_PAD_LEFT);
    }

    public function created_by(): \Illuminate\Database\Eloquent\Relations\BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function updated_by(): \Illuminate\Database\Eloquent\Relations\BelongsTo
    {
        return $this->belongsTo(User::class, 'updated_by');
    }

    public function deleted_by(): \Illuminate\Database\Eloquent\Relations\BelongsTo
    {
        return $this->belongsTo(User::class, 'deleted_by');
    }

    /**
     * Relation avec le journal comptable
     */
    public function journal(): \Illuminate\Database\Eloquent\Relations\BelongsTo
    {
        return $this->belongsTo(JournalComptable::class, 'journal_id');
    }

    public function scopeByName($query, $name)
    {
        return $query->where('name', 'LIKE', "%{$name}%");
    }

    public function scopeByType($query, $type)
    {
        return $query->where('type', $type);
    }

    public function scopeByStatus($query, $status)
    {
        return $query->where('status', $status);
    }

    public function scopeActif($query)
    {
        return $query->where('status', 'actif');
    }

    public function scopeInactif($query)
    {
        return $query->where('status', 'inactif');
    }
}

