<?php

namespace Asnec\SettingsErp\App\Models;

use Illuminate\Database\Eloquent\Model;

class EmailConfiguration extends Model
{
    protected $table = 'settings_emails_configurations';

    protected $fillable = [
        'nom',
        'module',
        'tag',
        'valeur',
        'jour_rappel',
    ];

    protected $casts = [
        'valeur'      => 'integer',
        'jour_rappel' => 'integer',
    ];

    /**
     * Récupère une config par son tag.
     * Retourne null si inexistante.
     */
    public static function getByTag(string $tag): ?self
    {
        return static::where('tag', $tag)->first();
    }
}
