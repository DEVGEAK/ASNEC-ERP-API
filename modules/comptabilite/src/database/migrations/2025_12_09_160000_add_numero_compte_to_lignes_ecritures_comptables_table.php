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
        Schema::table('lignes_ecritures_comptables', function (Blueprint $table) {
            $table->string('numero_compte', 50)->nullable()->after('compte_id')->comment('Numéro du compte comptable (code du plan comptable)');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('lignes_ecritures_comptables', function (Blueprint $table) {
            $table->dropColumn('numero_compte');
        });
    }
};
