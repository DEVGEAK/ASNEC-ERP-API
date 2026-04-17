<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        if (\Illuminate\Support\Facades\DB::connection()->getDatabaseName() === config('database.connections.master.database')) { return; }
        Schema::table('email_configurations', function (Blueprint $table) {
            // Ajouter le lien YouTube
            $table->string('social_youtube')->nullable()->after('social_instagram')->comment('Lien YouTube');
            
            // Ajouter les URLs des logos pour chaque réseau social
            $table->string('social_facebook_logo_url')->nullable()->after('social_facebook')->comment('URL du logo Facebook');
            $table->string('social_twitter_logo_url')->nullable()->after('social_twitter')->comment('URL du logo Twitter');
            $table->string('social_linkedin_logo_url')->nullable()->after('social_linkedin')->comment('URL du logo LinkedIn');
            $table->string('social_instagram_logo_url')->nullable()->after('social_instagram')->comment('URL du logo Instagram');
            $table->string('social_youtube_logo_url')->nullable()->after('social_youtube')->comment('URL du logo YouTube');
            
            // Ajouter un champ texte riche pour le bas de page
            $table->longText('footer_content_rich')->nullable()->after('footer_content')->comment('Contenu HTML riche du bas de page (éditeur riche)');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('email_configurations', function (Blueprint $table) {
            $table->dropColumn([
                'social_youtube',
                'social_facebook_logo_url',
                'social_twitter_logo_url',
                'social_linkedin_logo_url',
                'social_instagram_logo_url',
                'social_youtube_logo_url',
                'footer_content_rich',
            ]);
        });
    }
};

