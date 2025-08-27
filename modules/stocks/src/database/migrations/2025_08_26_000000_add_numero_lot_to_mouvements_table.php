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
        Schema::table('mouvements', function (Blueprint $table) {
            $table->string('numero_lot', 100)->nullable()->after('reference_id');
            $table->index(['article_id', 'entrepot_id', 'numero_lot']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('mouvements', function (Blueprint $table) {
            $table->dropIndex(['article_id', 'entrepot_id', 'numero_lot']);
            $table->dropColumn('numero_lot');
        });
    }
};