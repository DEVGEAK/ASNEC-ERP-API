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
        if (!Schema::hasTable('modele_factures')) {
            Schema::create('modele_factures', function (Blueprint $table) {
            $table->id();
            
            // Informations de base
            $table->string('nom')->comment('Nom du modèle de facture');
            $table->text('description')->nullable()->comment('Description du modèle');
            
            // Logo et en-tête
            $table->string('logo_url')->nullable()->comment('URL du logo à afficher dans l\'en-tête');
            $table->string('logo_alt')->nullable()->comment('Texte alternatif du logo');
            $table->text('header_content')->nullable()->comment('Contenu HTML de l\'en-tête');
            $table->string('header_background_color', 7)->default('#7F1D1D')->comment('Couleur de fond de l\'en-tête (hex)');
            $table->string('header_text_color', 7)->default('#FFFFFF')->comment('Couleur du texte de l\'en-tête (hex)');
            $table->integer('header_height')->nullable()->comment('Hauteur de l\'en-tête en pixels');
            $table->integer('header_padding_top')->default(20)->comment('Padding top de l\'en-tête');
            $table->integer('header_padding_bottom')->default(20)->comment('Padding bottom de l\'en-tête');
            $table->integer('header_padding_left')->default(30)->comment('Padding left de l\'en-tête');
            $table->integer('header_padding_right')->default(30)->comment('Padding right de l\'en-tête');
            
            // Informations entreprise (à gauche)
            $table->longText('left_content_rich')->nullable()->comment('Contenu HTML riche pour les informations à gauche');
            $table->integer('left_content_width')->default(300)->comment('Largeur du contenu gauche en pixels');
            $table->integer('left_content_padding_top')->default(0)->comment('Padding top du contenu gauche');
            $table->integer('left_content_padding_bottom')->default(0)->comment('Padding bottom du contenu gauche');
            $table->integer('left_content_padding_left')->default(0)->comment('Padding left du contenu gauche');
            $table->integer('left_content_padding_right')->default(0)->comment('Padding right du contenu gauche');
            
            // Pied de page (Footer)
            $table->longText('footer_content_rich')->nullable()->comment('Contenu HTML riche pour le pied de page');
            $table->integer('footer_font_size')->default(11)->comment('Taille de police du footer en pt');
            $table->string('footer_text_color', 7)->default('#000000')->comment('Couleur du texte du footer (hex)');
            $table->integer('footer_padding_top')->default(20)->comment('Padding top du footer');
            $table->integer('footer_padding_bottom')->default(20)->comment('Padding bottom du footer');
            $table->integer('footer_padding_left')->default(20)->comment('Padding left du footer');
            $table->integer('footer_padding_right')->default(20)->comment('Padding right du footer');
            
            // Dimensions du contenu principal
            $table->integer('content_width')->default(800)->comment('Largeur du contenu principal en pixels');
            $table->integer('content_padding_top')->default(20)->comment('Padding top du contenu');
            $table->integer('content_padding_bottom')->default(20)->comment('Padding bottom du contenu');
            $table->integer('content_padding_left')->default(20)->comment('Padding left du contenu');
            $table->integer('content_padding_right')->default(20)->comment('Padding right du contenu');
            
            // Couleurs du tableau des prestations
            $table->string('table_header_bg_color', 7)->default('#7F1D1D')->comment('Couleur de fond de l\'en-tête du tableau');
            $table->string('table_header_text_color', 7)->default('#FFFFFF')->comment('Couleur du texte de l\'en-tête du tableau');
            $table->string('table_footer_bg_color', 7)->default('#F3F4F6')->comment('Couleur de fond du pied du tableau');
            $table->string('table_footer_text_color', 7)->default('#000000')->comment('Couleur du texte du pied du tableau');
            
            // Informations entreprise
            $table->string('company_name')->nullable()->comment('Nom de l\'entreprise');
            $table->string('company_address')->nullable()->comment('Adresse de l\'entreprise');
            $table->string('company_phone')->nullable()->comment('Téléphone de l\'entreprise');
            $table->string('company_email')->nullable()->comment('Email de l\'entreprise');
            $table->string('company_website')->nullable()->comment('Site web de l\'entreprise');
            $table->string('company_siret')->nullable()->comment('SIRET de l\'entreprise');
            $table->string('company_tva')->nullable()->comment('Numéro TVA de l\'entreprise');
            
            // Statut
            $table->boolean('is_active')->default(true)->comment('Modèle actif ou non');
            $table->boolean('is_default')->default(false)->comment('Modèle par défaut');
            
            // Audit
            $table->unsignedBigInteger('created_by')->nullable();
            $table->unsignedBigInteger('updated_by')->nullable();
            $table->timestamps();
            $table->softDeletes();
            
            // Index
            $table->index('is_active');
            $table->index('is_default');
            $table->index('nom');
        });
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('modele_factures');
    }
};

