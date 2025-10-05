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
        Schema::table('plaintes', function (Blueprint $table) {
            $table->foreignId('categorie_plainte_id')->nullable()->after('description')->constrained('categorie_plaintes')->onDelete('set null');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('plaintes', function (Blueprint $table) {
            $table->dropForeign(['categorie_plainte_id']);
            $table->dropColumn('categorie_plainte_id');
        });
    }
};
