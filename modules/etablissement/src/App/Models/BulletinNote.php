<?php

namespace Asnec\Etablissement\App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class BulletinNote extends Model
{
    use HasFactory;

    protected $table = 'bulletin_notes';

    protected $guarded = [];

    protected $casts = [
        'coefficient' => 'decimal:2',
        'moyenne_matiere' => 'decimal:2',
        'moyenne_classe' => 'decimal:2',
        'points' => 'decimal:2',
        'moyenne_devoirs' => 'decimal:2',
        'moyenne_composition' => 'decimal:2',
    ];

    // Relations
    public function bulletin(): \Illuminate\Database\Eloquent\Relations\BelongsTo
    {
        return $this->belongsTo(Bulletin::class, 'bulletin_id');
    }

    public function matiere(): \Illuminate\Database\Eloquent\Relations\BelongsTo
    {
        return $this->belongsTo(Matiere::class, 'matiere_id');
    }
}
