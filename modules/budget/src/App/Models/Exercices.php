<?php

namespace Asnec\Budget\App\Models;

use Asnec\Users\App\Models\User;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class Exercices extends Model
{
    use HasFactory, SoftDeletes;

    protected $table = 'exercices';

    protected $guarded = [];

    protected $casts = [
        'date_debut' => 'date',
        'date_fin' => 'date',
        'solde_ouverture' => 'decimal:2',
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
        $lastExercice = self::withTrashed()
            ->orderBy('id', 'desc')
            ->first();

        $nextNumber = $lastExercice ? $lastExercice->id + 1 : 1;

        return 'EX' . str_pad($nextNumber, 6, '0', STR_PAD_LEFT);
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

    public function scopeByName($query, $name)
    {
        return $query->where('name', 'LIKE', "%{$name}%");
    }

    public function scopeByStatut($query, $statut)
    {
        return $query->where('statut', $statut);
    }

    public function scopeByDevise($query, $devise)
    {
        return $query->where('devise', $devise);
    }

    public function scopeActive($query)
    {
        return $query->where('statut', 'OUVERT');
    }

    public function scopeInactive($query)
    {
        return $query->where('statut', 'CLOTURE');
    }
}