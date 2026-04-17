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
        Schema::create('email_configurations', function (Blueprint $table) {
            $table->id();
            
            // Logo
            $table->string('logo_url')->nullable()->comment('URL du logo à afficher dans l\'en-tête');
            $table->string('logo_alt')->nullable()->comment('Texte alternatif du logo');
            
            // En-tête (Header)
            $table->text('header_content')->nullable()->comment('Contenu HTML de l\'en-tête');
            $table->string('header_background_color', 7)->default('#7F1D1D')->comment('Couleur de fond de l\'en-tête (hex)');
            $table->string('header_text_color', 7)->default('#FFFFFF')->comment('Couleur du texte de l\'en-tête (hex)');
            
            // Bas de page (Footer)
            $table->text('footer_content')->nullable()->comment('Contenu HTML du bas de page');
            $table->string('footer_background_color', 7)->default('#F3F4F6')->comment('Couleur de fond du bas de page (hex)');
            $table->string('footer_text_color', 7)->default('#6B7280')->comment('Couleur du texte du bas de page (hex)');
            
            // Informations de l'entreprise
            $table->string('company_name')->nullable()->comment('Nom de l\'entreprise');
            $table->string('company_address')->nullable()->comment('Adresse de l\'entreprise');
            $table->string('company_phone')->nullable()->comment('Téléphone de l\'entreprise');
            $table->string('company_email')->nullable()->comment('Email de l\'entreprise');
            $table->string('company_website')->nullable()->comment('Site web de l\'entreprise');
            
            // Réseaux sociaux (optionnel)
            $table->string('social_facebook')->nullable();
            $table->string('social_twitter')->nullable();
            $table->string('social_linkedin')->nullable();
            $table->string('social_instagram')->nullable();
            
            // Statut
            $table->boolean('is_active')->default(true)->comment('Configuration active ou non');
            
            // Audit
            $table->unsignedBigInteger('created_by')->nullable();
            $table->unsignedBigInteger('updated_by')->nullable();
            $table->timestamps();
            $table->softDeletes();
            
            // Index
            $table->index('is_active');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('email_configurations');
    }
};
