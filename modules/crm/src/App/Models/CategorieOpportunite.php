<?php

namespace Asnec\Crm\App\Models;

use Asnec\Users\App\Models\User;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;
use Asnec\Facades\ASNEC;

class CategorieOpportunite extends Model
{
    use HasFactory, SoftDeletes;

    protected $table = 'categorie_opportunite';
    protected $guarded = [];

    protected $casts = [
        'actif' => 'boolean',
    ];

    protected static function boot()
    {
        parent::boot();

        static::creating(function ($model) {
            if (empty($model->code)) {
                $model->code = ASNEC::generateUniqueCode(
                    model: new CategorieOpportunite(),
                    column: 'code',
                    prefix: 'CAT-OPP',
                    length: 10
                );
            }
        });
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
}

