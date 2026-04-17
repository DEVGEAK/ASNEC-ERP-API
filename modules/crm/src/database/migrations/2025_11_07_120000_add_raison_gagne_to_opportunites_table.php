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
        if (!Schema::hasTable('opportunites')) {
            return;
        }

        Schema::table('opportunites', function (Blueprint $table) {
            if (!Schema::hasColumn('opportunites', 'raison_gagne_id')) {
                $table->foreignId('raison_gagne_id')
                    ->nullable()
                    ->after('raison_perte_id')
                    ->constrained('raison_gagne')
                    ->nullOnDelete();

                $table->index('raison_gagne_id', 'idx_opportunites_raison_gagne_id');
            }
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        if (!Schema::hasTable('opportunites')) {
            return;
        }

        Schema::table('opportunites', function (Blueprint $table) {
            if (Schema::hasColumn('opportunites', 'raison_gagne_id')) {
                if ($this->hasIndex('opportunites', 'idx_opportunites_raison_gagne_id')) {
                    $table->dropIndex('idx_opportunites_raison_gagne_id');
                }

                $table->dropForeign(['raison_gagne_id']);
                $table->dropColumn('raison_gagne_id');
            }
        });
    }

    private function hasIndex(string $table, string $indexName): bool
    {
        $schemaManager = Schema::getConnection()->getDoctrineSchemaManager();
        $indexes = $schemaManager->listTableIndexes($table);

        return array_key_exists($indexName, $indexes);
    }
};

