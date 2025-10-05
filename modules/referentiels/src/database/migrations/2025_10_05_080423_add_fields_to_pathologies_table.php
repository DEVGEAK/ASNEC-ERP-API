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
        Schema::table('pathologies', function (Blueprint $table) {
            $table->boolean('gravite')->default(false)->after('description');
            $table->foreignId('categorie_pathologie_id')->nullable()->after('gravite')->constrained('categorie_pathologies')->onDelete('set null');
            $table->integer('seuil_alerte_epidemique')->nullable()->after('categorie_pathologie_id');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('pathologies', function (Blueprint $table) {
            $table->dropForeign(['categorie_pathologie_id']);
            $table->dropColumn(['gravite', 'categorie_pathologie_id', 'seuil_alerte_epidemique']);
        });
    }
};
