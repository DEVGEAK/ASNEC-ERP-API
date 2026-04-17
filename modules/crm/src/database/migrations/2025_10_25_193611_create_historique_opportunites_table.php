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
        Schema::create('historique_opportunites', function (Blueprint $table) {
            $table->id();
            $table->foreignId('opportunite_id')->constrained('opportunites')->cascadeOnDelete();
            $table->foreignId('user_id')->nullable()->constrained('users')->nullOnDelete()->comment('Utilisateur qui a effectué l\'action');
            $table->string('action')->comment('Type d\'action: creation, modification, changement_etape, etc.');
            $table->string('champ_modifie')->nullable()->comment('Nom du champ modifié');
            $table->text('ancienne_valeur')->nullable()->comment('Ancienne valeur');
            $table->text('nouvelle_valeur')->nullable()->comment('Nouvelle valeur');
            $table->json('details')->nullable()->comment('Détails supplémentaires de l\'action');
            $table->timestamps();
            
            // Index pour optimiser les recherches
            $table->index(['opportunite_id', 'created_at']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('historique_opportunites');
    }
};
