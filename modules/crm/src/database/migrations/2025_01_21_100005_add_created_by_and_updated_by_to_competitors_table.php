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
        // Vérifier que la table existe avant d'essayer de la modifier
        if (!Schema::hasTable('competitors')) {
            return;
        }

        Schema::table('competitors', function (Blueprint $table) {
            if (!Schema::hasColumn('competitors', 'created_by')) {
                $table->foreignId('created_by')->nullable()->after('actif')->constrained('users')->onDelete('set null');
            }
            if (!Schema::hasColumn('competitors', 'updated_by')) {
                $table->foreignId('updated_by')->nullable()->after('created_by')->constrained('users')->onDelete('set null');
            }
        });
        
        // Ajouter les index séparément pour éviter les erreurs
        Schema::table('competitors', function (Blueprint $table) {
            if (Schema::hasColumn('competitors', 'created_by')) {
                try {
                    $table->index('created_by', 'idx_competitors_created_by');
                } catch (\Exception $e) {
                    // Index existe déjà, ignorer
                }
            }
            if (Schema::hasColumn('competitors', 'updated_by')) {
                try {
                    $table->index('updated_by', 'idx_competitors_updated_by');
                } catch (\Exception $e) {
                    // Index existe déjà, ignorer
                }
            }
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('competitors', function (Blueprint $table) {
            $table->dropIndex('idx_competitors_created_by');
            $table->dropIndex('idx_competitors_updated_by');
            $table->dropForeign(['created_by']);
            $table->dropForeign(['updated_by']);
            $table->dropColumn(['created_by', 'updated_by']);
        });
    }
};

