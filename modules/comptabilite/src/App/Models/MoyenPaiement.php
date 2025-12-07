<?php

namespace Asnec\Comptabilite\App\Models;

use Asnec\Users\App\Models\User;
use Asnec\Comptabilite\App\Models\JournalComptable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class MoyenPaiement extends Model
{
    use HasFactory, SoftDeletes;

    protected $table = 'moyen_paiement';

    protected $guarded = [];

    protected $casts = [
        'journal_id' => 'integer',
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
        $lastMoyen = self::withTrashed()
            ->orderBy('id', 'desc')
            ->first();

        $nextNumber = $lastMoyen ? $lastMoyen->id + 1 : 1;

        return 'MP' . str_pad($nextNumber, 6, '0', STR_PAD_LEFT);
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

    public function journal(): \Illuminate\Database\Eloquent\Relations\BelongsTo
    {
        return $this->belongsTo(JournalComptable::class, 'journal_id');
    }

    public function scopeByName($query, $name)
    {
        return $query->where('name', 'LIKE', "%{$name}%");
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

