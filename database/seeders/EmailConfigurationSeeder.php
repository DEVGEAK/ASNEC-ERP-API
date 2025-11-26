<?php

namespace Database\Seeders;

use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;
use Asnec\Communication\App\Models\EmailConfiguration;
use Illuminate\Support\Facades\DB;

class EmailConfigurationSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        // Désactiver toutes les configurations existantes
        DB::table('email_configurations')->update(['is_active' => false]);

        // Créer une configuration email exemple complète
        EmailConfiguration::create([
            // Logo
            'logo_url' => 'https://via.placeholder.com/200x80?text=VOTRE+LOGO',
            'logo_alt' => 'Logo de votre entreprise',

            // Header Configuration
            'header_content' => '<h1 style="margin: 0; color: #ffffff;">Votre Entreprise</h1>',
            'header_background_color' => '#7F1D1D',
            'header_text_color' => '#FFFFFF',
            'header_height' => '120',
            'header_padding_top' => '20',
            'header_padding_bottom' => '20',
            'header_padding_left' => '30',
            'header_padding_right' => '30',

            // Footer Configuration
            'footer_content' => 'Merci de votre confiance',
            'footer_background_color' => '#F3F4F6',
            'footer_text_color' => '#6B7280',
            'footer_height' => '150',
            'footer_padding_top' => '20',
            'footer_padding_bottom' => '20',
            'footer_padding_left' => '30',
            'footer_padding_right' => '30',

            // Company Information
            'company_name' => 'ASNEC SARL',
            'company_address' => '123 Rue de l\'Exemple, Brazzaville, Congo',
            'company_phone' => '+242 06 123 45 67',
            'company_email' => 'contact@asnec.com',
            'company_website' => 'https://www.asnec.com',

            // Social Media
            'social_facebook' => 'https://facebook.com/votre-page',
            'social_facebook_logo_url' => 'https://cdn-icons-png.flaticon.com/512/733/733547.png',
            'social_twitter' => 'https://twitter.com/votre-compte',
            'social_twitter_logo_url' => 'https://cdn-icons-png.flaticon.com/512/733/733579.png',
            'social_linkedin' => 'https://linkedin.com/company/votre-entreprise',
            'social_linkedin_logo_url' => 'https://cdn-icons-png.flaticon.com/512/733/733561.png',
            'social_instagram' => 'https://instagram.com/votre-compte',
            'social_instagram_logo_url' => 'https://cdn-icons-png.flaticon.com/512/733/733558.png',
            'social_youtube' => 'https://youtube.com/@votre-chaine',
            'social_youtube_logo_url' => 'https://cdn-icons-png.flaticon.com/512/733/733646.png',

            // Footer Content Rich
            'footer_content_rich' => '<p style="text-align: center; margin: 0; font-size: 12px;">Cet email est généré automatiquement, merci de ne pas y répondre.</p>',

            // Page Layout
            'page_width_type' => 'centered',
            'page_width' => '600',
            'content_text_align' => 'left',
            'content_padding_top' => '20',
            'content_padding_bottom' => '20',
            'content_padding_left' => '20',
            'content_padding_right' => '20',

            // Templates de Proposition Commerciale avec VARIABLES
            'proposition_email_subject' => 'Proposition Commerciale - {code_opportunite}{code_tiers}',
            'proposition_email_body' => "Bonjour {nom_complet}{raison_sociale},

Nous avons le plaisir de vous transmettre notre proposition commerciale.

Vous trouverez en pièce jointe le détail de notre offre correspondant à votre demande concernant {code_opportunite}{code_tiers}.

N'hésitez pas à nous contacter pour toute question ou précision.

Cordialement,
L'équipe ASNEC",

            // Couleurs de la Proposition Commerciale
            'proposition_table_header_bg_color' => '#b91c1c', // Rouge foncé pour l'entête du tableau
            'proposition_table_footer_bg_color' => '#b91c1c', // Rouge foncé pour le footer (totaux)

            // Status
            'is_active' => true,
            'created_by' => 1,
            'updated_by' => 1,
        ]);

        $this->command->info('✅ Configuration email créée avec succès !');
        $this->command->info('📧 Templates de proposition configurés avec les variables suivantes :');
        $this->command->info('   - {nom_complet} : Nom complet du lead');
        $this->command->info('   - {raison_sociale} : Raison sociale du tiers/entreprise');
        $this->command->info('   - {code_opportunite} : Code de l\'opportunité');
        $this->command->info('   - {code_tiers} : Code du tiers');
    }
}
