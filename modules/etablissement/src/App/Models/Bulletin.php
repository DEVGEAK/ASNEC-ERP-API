<?php

namespace Asnec\Etablissement\App\Models;

use Asnec\Referentiels\App\Models\Department;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class Bulletin extends Model
{
    use HasFactory, SoftDeletes;

    protected $table = 'bulletins';

    protected $guarded = [];

    protected $casts = [
        'eleve_date_naissance' => 'date',
        'moyenne_generale' => 'decimal:2',
        'total_points' => 'decimal:2',
        'total_coefficients' => 'decimal:2',
        'date_emission' => 'date',
        'date_validation' => 'date',
    ];

    protected static function boot()
    {
        parent::boot();

        static::creating(function ($model) {
            if (empty($model->numero_bulletin)) {
                $model->numero_bulletin = self::generateNumeroBulletin();
            }
            if (empty($model->hash_verification)) {
                $model->hash_verification = self::generateHashVerification($model);
            }
        });
    }

    /**
     * Générer un numéro de bulletin unique
     */
    public static function generateNumeroBulletin(): string
    {
        $year = date('Y');
        $lastBulletin = self::withTrashed()
            ->where('numero_bulletin', 'LIKE', "BULL-{$year}-%")
            ->orderBy('id', 'desc')
            ->first();

        if ($lastBulletin) {
            $lastNumber = (int) substr($lastBulletin->numero_bulletin, -3);
            $nextNumber = $lastNumber + 1;
        } else {
            $nextNumber = 1;
        }

        return "BULL-{$year}-" . str_pad($nextNumber, 3, '0', STR_PAD_LEFT);
    }

    /**
     * Générer un hash de vérification pour le QR code
     */
    public static function generateHashVerification($bulletin): string
    {
        $data = [
            'eleve_id' => $bulletin->eleve_id,
            'periode_id' => $bulletin->periode_id,
            'classe_id' => $bulletin->classe_id,
            'date_emission' => $bulletin->date_emission ?? now(),
            'random' => uniqid()
        ];

        return hash('sha256', json_encode($data));
    }

    // Relations
    public function eleve(): \Illuminate\Database\Eloquent\Relations\BelongsTo
    {
        return $this->belongsTo(Eleve::class, 'eleve_id');
    }

    public function periode(): \Illuminate\Database\Eloquent\Relations\BelongsTo
    {
        return $this->belongsTo(Periode::class, 'periode_id');
    }

    public function classe(): \Illuminate\Database\Eloquent\Relations\BelongsTo
    {
        return $this->belongsTo(Classe::class, 'classe_id');
    }

    public function anneeScolaire(): \Illuminate\Database\Eloquent\Relations\BelongsTo
    {
        return $this->belongsTo(AnneeScolaire::class, 'annee_scolaire_id');
    }

    public function department(): \Illuminate\Database\Eloquent\Relations\BelongsTo
    {
        return $this->belongsTo(Department::class, 'department_id');
    }

    public function notes(): \Illuminate\Database\Eloquent\Relations\HasMany
    {
        return $this->hasMany(BulletinNote::class, 'bulletin_id');
    }

    public function validateur(): \Illuminate\Database\Eloquent\Relations\BelongsTo
    {
        return $this->belongsTo(\App\Models\User::class, 'valide_par');
    }
}
