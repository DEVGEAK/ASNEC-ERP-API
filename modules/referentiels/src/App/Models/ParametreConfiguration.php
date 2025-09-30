<?php

namespace Asnec\Referentiels\App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class ParametreConfiguration extends Model
{
    use HasFactory;

    protected $table = 'parametres_configuration';

    protected $fillable = [
        'parametre_analyse_id',
        'format_saisie',
        'min_value',
        'max_value',
        'masque_saisie',
        'regex_validation',
        'placeholder',
        'aide_saisie',
        'obligatoire'
    ];

    protected $casts = [
        'min_value' => 'decimal:2',
        'max_value' => 'decimal:2',
        'obligatoire' => 'boolean'
    ];

    /**
     * Les valeurs autorisées pour format_saisie
     */
    public const FORMAT_SAISIE_OPTIONS = ['input_number', 'input_text', 'select', 'textarea'];

    /**
     * Relations
     */
    public function parametreAnalyse(): \Illuminate\Database\Eloquent\Relations\BelongsTo
    {
        return $this->belongsTo(ParametreAnalyse::class, 'parametre_analyse_id');
    }
}