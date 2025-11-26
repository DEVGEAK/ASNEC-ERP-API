<?php

namespace Asnec\Communication\App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class EmailConfiguration extends Model
{
    use SoftDeletes;

    protected $table = 'email_configurations';

    protected $fillable = [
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
        'footer_content',
        'footer_background_color',
        'footer_text_color',
        'footer_height',
        'footer_padding_top',
        'footer_padding_bottom',
        'footer_padding_left',
        'footer_padding_right',
        'company_name',
        'company_address',
        'company_phone',
        'company_email',
        'company_website',
        'social_facebook',
        'social_facebook_logo_url',
        'social_twitter',
        'social_twitter_logo_url',
        'social_linkedin',
        'social_linkedin_logo_url',
        'social_instagram',
        'social_instagram_logo_url',
        'social_youtube',
        'social_youtube_logo_url',
        'footer_content_rich',
        'page_width_type',
        'page_width',
        'content_text_align',
        'content_padding_top',
        'content_padding_bottom',
        'content_padding_left',
        'content_padding_right',
        'is_active',
        'proposition_email_subject',
        'proposition_email_body',
        'proposition_table_header_bg_color',
        'proposition_table_footer_bg_color',
        'created_by',
        'updated_by',
    ];

    protected $casts = [
        'is_active' => 'boolean',
    ];

    /**
     * Récupérer la configuration active
     */
    public static function getActive(): ?self
    {
        return static::where('is_active', true)->first();
    }

    /**
     * Activer cette configuration et désactiver les autres
     */
    public function activate(): void
    {
        static::where('id', '!=', $this->id)->update(['is_active' => false]);
        $this->update(['is_active' => true]);
    }
}

