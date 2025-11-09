<?php

namespace Asnec\Crm\App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class FactureConfiguration extends Model
{
    use SoftDeletes;

    protected $table = 'facture_configurations';

    protected $fillable = [
        'entreprise_id',
        'logo_url',
        'left_content_rich',
        'left_content_width',
        'left_content_padding_top',
        'left_content_padding_bottom',
        'left_content_padding_left',
        'left_content_padding_right',
        'footer_content_rich',
        'footer_font_size',
        'footer_text_color',
        'footer_padding_top',
        'footer_padding_bottom',
        'footer_padding_left',
        'footer_padding_right',
        'content_width',
        'content_padding_top',
        'content_padding_bottom',
        'content_padding_left',
        'content_padding_right',
        'name',
        'is_active',
        'is_default',
        'created_by',
        'updated_by',
    ];

    protected $casts = [
        'is_active' => 'boolean',
        'is_default' => 'boolean',
        'left_content_width' => 'integer',
        'left_content_padding_top' => 'integer',
        'left_content_padding_bottom' => 'integer',
        'left_content_padding_left' => 'integer',
        'left_content_padding_right' => 'integer',
        'footer_font_size' => 'integer',
        'footer_padding_top' => 'integer',
        'footer_padding_bottom' => 'integer',
        'footer_padding_left' => 'integer',
        'footer_padding_right' => 'integer',
        'content_width' => 'integer',
        'content_padding_top' => 'integer',
        'content_padding_bottom' => 'integer',
        'content_padding_left' => 'integer',
        'content_padding_right' => 'integer',
    ];

    /**
     * Relation avec l'entreprise
     */
    public function entreprise(): \Illuminate\Database\Eloquent\Relations\BelongsTo
    {
        return $this->belongsTo(\Asnec\Comptabilite\App\Models\Entreprise::class, 'entreprise_id');
    }

    /**
     * Récupérer la configuration active
     */
    public static function getActive(): ?self
    {
        return static::where('is_active', true)->first();
    }

    /**
     * Récupérer la configuration par défaut
     */
    public static function getDefault(): ?self
    {
        return static::where('is_default', true)->first();
    }

    /**
     * Activer cette configuration et désactiver les autres
     */
    public function activate(): void
    {
        static::where('id', '!=', $this->id)->update(['is_active' => false]);
        $this->update(['is_active' => true]);
    }

    /**
     * Définir cette configuration comme défaut et désactiver les autres
     */
    public function setAsDefault(): void
    {
        static::where('id', '!=', $this->id)->update(['is_default' => false]);
        $this->update(['is_default' => true]);
    }

    /**
     * Accessor pour corriger l'URL du logo si nécessaire
     */
    public function getLogoUrlAttribute($value): ?string
    {
        if (!$value) {
            return null;
        }

        // Si c'est déjà une URL complète valide (pas localhost), la retourner telle quelle
        if (filter_var($value, FILTER_VALIDATE_URL) && !str_contains($value, 'localhost')) {
            return $value;
        }

        // Obtenir l'URL de base depuis la requête si disponible, sinon depuis la config
        try {
            if (request()) {
                $scheme = request()->getScheme();
                $host = request()->getHost();
                $port = request()->getPort();
                
                // Construire l'URL de base avec le port si nécessaire
                $baseUrl = $scheme . '://' . $host;
                if ($port && $port != 80 && $port != 443) {
                    $baseUrl .= ':' . $port;
                }
            } else {
                $baseUrl = config('app.url');
            }
        } catch (\Exception $e) {
            $baseUrl = config('app.url');
        }

        // Si c'est une URL localhost, extraire le chemin et reconstruire avec la bonne base
        if (str_contains($value, 'localhost')) {
            // Extraire le chemin (tout après localhost)
            $path = preg_replace('#https?://[^/]+#', '', $value);
            return $baseUrl . $path;
        }

        // Si c'est un chemin relatif, construire l'URL complète
        if (str_starts_with($value, '/storage/')) {
            return $baseUrl . $value;
        }

        // Si c'est juste un chemin sans /storage/, l'ajouter
        if (!str_starts_with($value, '/')) {
            return $baseUrl . '/storage/' . $value;
        }

        return $value;
    }
}

