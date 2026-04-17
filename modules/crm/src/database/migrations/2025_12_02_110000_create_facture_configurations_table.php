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
        Schema::create('facture_configurations', function (Blueprint $table) {
            $table->id();
            
            // Référence entreprise
            $table->foreignId('entreprise_id')->nullable()->constrained('entreprises')->nullOnDelete()->comment('Entreprise associée à cette configuration');
            
            // Logo
            $table->string('logo_url')->nullable()->comment('URL du logo');
            
            // Informations à gauche
            $table->longText('left_content_rich')->nullable()->comment('Contenu HTML riche pour les informations à gauche (texte riche)');
            $table->integer('left_content_width')->default(300)->comment('Largeur du contenu gauche en pixels');
            $table->integer('left_content_padding_top')->default(0)->comment('Padding top du contenu gauche en pixels');
            $table->integer('left_content_padding_bottom')->default(0)->comment('Padding bottom du contenu gauche en pixels');
            $table->integer('left_content_padding_left')->default(0)->comment('Padding left du contenu gauche en pixels');
            $table->integer('left_content_padding_right')->default(0)->comment('Padding right du contenu gauche en pixels');
            
            // Texte de bas (Footer)
            $table->longText('footer_content_rich')->nullable()->comment('Contenu HTML riche pour le texte de bas (texte riche)');
            $table->integer('footer_font_size')->default(11)->comment('Taille de police du footer en pt');
            $table->string('footer_text_color', 7)->default('#000000')->comment('Couleur du texte du footer (hex)');
            $table->integer('footer_padding_top')->default(20)->comment('Padding top du footer en pixels');
            $table->integer('footer_padding_bottom')->default(20)->comment('Padding bottom du footer en pixels');
            $table->integer('footer_padding_left')->default(20)->comment('Padding left du footer en pixels');
            $table->integer('footer_padding_right')->default(20)->comment('Padding right du footer en pixels');
            
            // Dimensions du contenu
            $table->integer('content_width')->default(800)->comment('Largeur du contenu principal en pixels');
            $table->integer('content_padding_top')->default(20)->comment('Padding top du contenu en pixels');
            $table->integer('content_padding_bottom')->default(20)->comment('Padding bottom du contenu en pixels');
            $table->integer('content_padding_left')->default(20)->comment('Padding left du contenu en pixels');
            $table->integer('content_padding_right')->default(20)->comment('Padding right du contenu en pixels');
            
            // Métadonnées
            $table->string('name')->nullable()->comment('Nom de la configuration');
            $table->boolean('is_active')->default(true)->comment('Configuration active ou non');
            $table->boolean('is_default')->default(false)->comment('Configuration par défaut');
            
            // Audit
            $table->unsignedBigInteger('created_by')->nullable();
            $table->unsignedBigInteger('updated_by')->nullable();
            $table->timestamps();
            $table->softDeletes();
            
            // Index
            $table->index('entreprise_id');
            $table->index('is_active');
            $table->index('is_default');
            $table->index('name');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('facture_configurations');
    }
};

