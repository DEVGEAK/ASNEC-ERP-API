<?php

namespace Asnec\Comptabilite\App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class ModeleFacture extends Model
{
    use SoftDeletes;

    protected $table = 'modele_factures';

    protected $fillable = [
        'nom',
        'description',
        'logo_url',
        'logo_alt',
        'header_content',
        'header_background_color',
        'header_text_color',
        'header_height',
        'header_padding_top',
        'header_padding_bottom',
        'header_padding_left',
        'header_padding_right',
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
        'table_header_bg_color',
        'table_header_text_color',
        'table_footer_bg_color',
        'table_footer_text_color',
        'company_name',
        'company_address',
        'company_phone',
        'company_email',
        'company_website',
        'company_siret',
        'company_tva',
        'is_active',
        'is_default',
        'created_by',
        'updated_by',
    ];

    protected $casts = [
        'is_active' => 'boolean',
        'is_default' => 'boolean',
        'header_height' => 'integer',
        'header_padding_top' => 'integer',
        'header_padding_bottom' => 'integer',
        'header_padding_left' => 'integer',
        'header_padding_right' => 'integer',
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
     * Récupérer le modèle actif
     */
    public static function getActive(): ?self
    {
        return static::where('is_active', true)
            ->where('is_default', true)
            ->first() ?? static::where('is_active', true)->first();
    }

    /**
     * Activer ce modèle et désactiver les autres
     */
    public function activate(): void
    {
        static::where('id', '!=', $this->id)->update(['is_default' => false]);
        $this->update(['is_active' => true, 'is_default' => true]);
    }

    /**
     * Définir comme modèle par défaut
     */
    public function setAsDefault(): void
    {
        static::where('id', '!=', $this->id)->update(['is_default' => false]);
        $this->update(['is_default' => true]);
    }
}

