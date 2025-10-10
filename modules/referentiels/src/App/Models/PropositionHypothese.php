<?php

namespace Asnec\Referentiels\App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;

class PropositionHypothese extends Model
{
    use HasFactory, SoftDeletes;

    protected $table = 'proposition_hypotheses';

    protected $guarded = [];

    protected $casts = [
        'actif' => 'boolean',
        'score_seuil' => 'decimal:2',
    ];

    public function pathologie(): BelongsTo
    {
        return $this->belongsTo(Pathologie::class, 'pathologie_id');
    }

    public function assistantConsultation(): BelongsTo
    {
        return $this->belongsTo(AssistantConsultation::class, 'assistant_consultation_id');
    }

    public function symptomes(): BelongsToMany
    {
        return $this->belongsToMany(Symptome::class, 'proposition_hypothese_symptome', 'proposition_hypothese_id', 'symptome_id')
            ->withPivot('poids', 'presence_obligatoire', 'ordre_importance', 'commentaire')
            ->withTimestamps()
            ->using(PropositionHypotheseSymptome::class);
    }
}
