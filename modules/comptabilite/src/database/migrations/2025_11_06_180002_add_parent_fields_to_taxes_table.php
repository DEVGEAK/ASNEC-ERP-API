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
        Schema::table('taxes', function (Blueprint $table) {
            if (!Schema::hasColumn('taxes', 'parent_id')) {
                $table->foreignId('parent_id')->nullable()->after('type_taxe_id')
                    ->constrained('taxes')->onDelete('set null')
                    ->comment('Taxe parente (pour les taxes CA qui s\'appliquent sur une autre taxe)');
            }
            
            if (!Schema::hasColumn('taxes', 'taux_applicable_parent')) {
                $table->decimal('taux_applicable_parent', 5, 2)->nullable()
                    ->after('parent_id')
                    ->comment('Taux applicable sur la taxe parente (%)');
            }
        });

        // Ajouter les index manquants
        Schema::table('taxes', function (Blueprint $table) {
            if (Schema::hasColumn('taxes', 'parent_id')) {
                try {
                    $table->index('parent_id');
                } catch (\Exception $e) {
                    // Index peut déjà exister, ignorer l'erreur
                }
            }
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('taxes', function (Blueprint $table) {
            if (Schema::hasColumn('taxes', 'taux_applicable_parent')) {
                $table->dropColumn('taux_applicable_parent');
            }
            
            if (Schema::hasColumn('taxes', 'parent_id')) {
                $table->dropForeign(['parent_id']);
                $table->dropColumn('parent_id');
            }
        });
    }
};

