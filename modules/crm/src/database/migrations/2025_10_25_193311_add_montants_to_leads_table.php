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
        Schema::table('leads', function (Blueprint $table) {
            $table->decimal('montant_previsionnel', 15, 2)->nullable()->after('note_interne')->comment('Montant prévisionnel HT de l\'affaire');
            $table->decimal('montant_final', 15, 2)->nullable()->after('montant_previsionnel')->comment('Montant final réalisé HT');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('leads', function (Blueprint $table) {
            $table->dropColumn(['montant_previsionnel', 'montant_final']);
        });
    }
};
