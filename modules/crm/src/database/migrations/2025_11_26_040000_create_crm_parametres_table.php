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
        Schema::create('crm_parametres', function (Blueprint $table) {
            $table->id();

            // Paramètres pour les leads - Niveau d'intérêt
            $table->string('lead_interet_eleve_couleur', 20)->default('#10b981'); // green-500
            $table->string('lead_interet_moyen_couleur', 20)->default('#f97316'); // orange-500
            $table->string('lead_interet_faible_couleur', 20)->default('#3b82f6'); // blue-500

            // Paramètres pour les opportunités - Priorité
            $table->string('opportunite_priorite_critique_couleur', 20)->default('#ef4444'); // red-500
            $table->string('opportunite_priorite_haute_couleur', 20)->default('#f97316'); // orange-500
            $table->string('opportunite_priorite_moyenne_couleur', 20)->default('#3b82f6'); // blue-500
            $table->string('opportunite_priorite_basse_couleur', 20)->default('#6b7280'); // gray-500

            // Métadonnées
            $table->boolean('is_active')->default(true);
            $table->unsignedBigInteger('created_by')->nullable();
            $table->unsignedBigInteger('updated_by')->nullable();

            $table->timestamps();
            $table->softDeletes();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('crm_parametres');
    }
};
