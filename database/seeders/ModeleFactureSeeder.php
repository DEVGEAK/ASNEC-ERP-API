<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Asnec\Crm\App\Models\ModeleFacture;
use Illuminate\Support\Facades\DB;

class ModeleFactureSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        // Désactiver tous les modèles existants
        DB::table('modele_factures')->update(['is_default' => false]);

        // Modèle 1 : Modèle Classique
        ModeleFacture::create([
            'nom' => 'Modèle Classique',
            'description' => 'Modèle de facture classique avec en-tête rouge et informations entreprise à gauche',
            'logo_url' => 'https://via.placeholder.com/200x80?text=LOGO',
            'logo_alt' => 'Logo de l\'entreprise',
            'header_content' => '<h1 style="margin: 0; color: #ffffff; font-size: 24px;">FACTURE</h1>',
            'header_background_color' => '#7F1D1D',
            'header_text_color' => '#FFFFFF',
            'header_height' => 120,
            'header_padding_top' => 20,
            'header_padding_bottom' => 20,
            'header_padding_left' => 30,
            'header_padding_right' => 30,
            'left_content_rich' => '<div style="font-size: 11pt;">
                <p><strong>ASNEC SARL</strong></p>
                <p>123 Rue de l\'Exemple<br>Brazzaville, Congo</p>
                <p>Tél: +242 06 123 45 67<br>Email: contact@asnec.com</p>
                <p>SIRET: 12345678901234<br>TVA: FR12345678901</p>
            </div>',
            'left_content_width' => 300,
            'left_content_padding_top' => 20,
            'left_content_padding_bottom' => 20,
            'left_content_padding_left' => 20,
            'left_content_padding_right' => 20,
            'footer_content_rich' => '<div style="text-align: center; font-size: 10pt; color: #666;">
                <p>Merci de votre confiance</p>
                <p>ASNEC SARL - www.asnec.com</p>
                <p>Conditions de paiement : 30 jours net</p>
            </div>',
            'footer_font_size' => 11,
            'footer_text_color' => '#000000',
            'footer_padding_top' => 20,
            'footer_padding_bottom' => 20,
            'footer_padding_left' => 20,
            'footer_padding_right' => 20,
            'content_width' => 800,
            'content_padding_top' => 20,
            'content_padding_bottom' => 20,
            'content_padding_left' => 20,
            'content_padding_right' => 20,
            'table_header_bg_color' => '#7F1D1D',
            'table_header_text_color' => '#FFFFFF',
            'table_footer_bg_color' => '#F3F4F6',
            'table_footer_text_color' => '#000000',
            'company_name' => 'ASNEC SARL',
            'company_address' => '123 Rue de l\'Exemple, Brazzaville, Congo',
            'company_phone' => '+242 06 123 45 67',
            'company_email' => 'contact@asnec.com',
            'company_website' => 'https://www.asnec.com',
            'company_siret' => '12345678901234',
            'company_tva' => 'FR12345678901',
            'is_active' => true,
            'is_default' => true,
            'created_by' => 1,
            'updated_by' => 1,
        ]);

        // Modèle 2 : Modèle Moderne
        ModeleFacture::create([
            'nom' => 'Modèle Moderne',
            'description' => 'Modèle de facture moderne avec design épuré et couleurs bleues',
            'logo_url' => 'https://via.placeholder.com/200x80?text=LOGO',
            'logo_alt' => 'Logo de l\'entreprise',
            'header_content' => '<h1 style="margin: 0; color: #ffffff; font-size: 28px; font-weight: 300;">FACTURE</h1>',
            'header_background_color' => '#1E40AF',
            'header_text_color' => '#FFFFFF',
            'header_height' => 100,
            'header_padding_top' => 25,
            'header_padding_bottom' => 25,
            'header_padding_left' => 40,
            'header_padding_right' => 40,
            'left_content_rich' => '<div style="font-size: 11pt; line-height: 1.6;">
                <p style="font-size: 14pt; font-weight: bold; margin-bottom: 10px;">ASNEC SARL</p>
                <p style="color: #666; margin-bottom: 8px;">123 Rue de l\'Exemple<br>Brazzaville, Congo</p>
                <p style="margin-bottom: 8px;">📞 +242 06 123 45 67<br>✉️ contact@asnec.com</p>
                <p style="color: #999; font-size: 10pt;">SIRET: 12345678901234<br>TVA: FR12345678901</p>
            </div>',
            'left_content_width' => 280,
            'left_content_padding_top' => 30,
            'left_content_padding_bottom' => 30,
            'left_content_padding_left' => 30,
            'left_content_padding_right' => 30,
            'footer_content_rich' => '<div style="text-align: center; font-size: 9pt; color: #888; padding: 15px 0; border-top: 1px solid #e5e7eb;">
                <p style="margin: 5px 0;">Merci de votre confiance</p>
                <p style="margin: 5px 0;"><strong>ASNEC SARL</strong> - www.asnec.com</p>
                <p style="margin: 5px 0;">Conditions de paiement : 30 jours net</p>
            </div>',
            'footer_font_size' => 10,
            'footer_text_color' => '#666666',
            'footer_padding_top' => 15,
            'footer_padding_bottom' => 15,
            'footer_padding_left' => 20,
            'footer_padding_right' => 20,
            'content_width' => 850,
            'content_padding_top' => 30,
            'content_padding_bottom' => 30,
            'content_padding_left' => 30,
            'content_padding_right' => 30,
            'table_header_bg_color' => '#1E40AF',
            'table_header_text_color' => '#FFFFFF',
            'table_footer_bg_color' => '#EFF6FF',
            'table_footer_text_color' => '#1E40AF',
            'company_name' => 'ASNEC SARL',
            'company_address' => '123 Rue de l\'Exemple, Brazzaville, Congo',
            'company_phone' => '+242 06 123 45 67',
            'company_email' => 'contact@asnec.com',
            'company_website' => 'https://www.asnec.com',
            'company_siret' => '12345678901234',
            'company_tva' => 'FR12345678901',
            'is_active' => true,
            'is_default' => false,
            'created_by' => 1,
            'updated_by' => 1,
        ]);

        $this->command->info('✅ 2 modèles de facture créés avec succès !');
        $this->command->info('   - Modèle Classique (par défaut)');
        $this->command->info('   - Modèle Moderne');
    }
}

