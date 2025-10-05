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
        Schema::table('symptomes', function (Blueprint $table) {
            $table->foreignId('categorie_symptome_id')->nullable()->after('description')->constrained('categorie_symptomes')->onDelete('set null');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('symptomes', function (Blueprint $table) {
            $table->dropForeign(['categorie_symptome_id']);
            $table->dropColumn('categorie_symptome_id');
        });
    }
};
