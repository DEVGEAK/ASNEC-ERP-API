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
        Schema::table('plan_comptable', function (Blueprint $table) {
            if (!Schema::hasColumn('plan_comptable', 'modele_plan_comptable_id')) {
                $table->unsignedBigInteger('modele_plan_comptable_id')->nullable()->after('nature');
                
                // Vérifier si la table modele_plan_comptable existe avant d'ajouter la clé étrangère
                if (Schema::hasTable('modele_plan_comptable')) {
                    $table->foreign('modele_plan_comptable_id')
                        ->references('id')
                        ->on('modele_plan_comptable')
                        ->onDelete('set null');
                }
            }
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('plan_comptable', function (Blueprint $table) {
            if (Schema::hasColumn('plan_comptable', 'modele_plan_comptable_id')) {
                try {
                    $table->dropForeign(['modele_plan_comptable_id']);
                } catch (\Exception $e) {
                    // La clé étrangère n'existe peut-être pas, continuer
                }
                $table->dropColumn('modele_plan_comptable_id');
            }
        });
    }
};
