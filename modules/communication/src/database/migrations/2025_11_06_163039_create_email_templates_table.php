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
        Schema::create('email_templates', function (Blueprint $table) {
            $table->id();
            
            // Informations de base
            $table->string('name')->comment('Nom du modèle');
            $table->string('subject')->comment('Sujet de l\'email (peut contenir des variables)');
            $table->longText('content')->comment('Contenu HTML formaté du modèle (éditeur riche)');
            
            // Description et catégorie
            $table->text('description')->nullable()->comment('Description du modèle');
            $table->string('category')->nullable()->comment('Catégorie du modèle (ex: commercial, support, marketing)');
            
            // Variables disponibles
            $table->json('available_variables')->nullable()->comment('Liste des variables disponibles pour ce modèle');
            
            // Statut
            $table->boolean('is_active')->default(true)->comment('Modèle actif ou non');
            $table->boolean('is_default')->default(false)->comment('Modèle par défaut');
            
            // Statistiques
            $table->integer('usage_count')->default(0)->comment('Nombre de fois que le modèle a été utilisé');
            $table->timestamp('last_used_at')->nullable()->comment('Date de dernière utilisation');
            
            // Audit
            $table->unsignedBigInteger('created_by')->nullable();
            $table->unsignedBigInteger('updated_by')->nullable();
            $table->timestamps();
            $table->softDeletes();
            
            // Index
            $table->index('is_active');
            $table->index('is_default');
            $table->index('category');
            $table->index('name');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('email_templates');
    }
};
