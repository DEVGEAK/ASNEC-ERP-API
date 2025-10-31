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
        Schema::table('declarations_tva', function (Blueprint $table) {
            $table->date('date_limite_paiement')->nullable()->change();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('declarations_tva', function (Blueprint $table) {
            $table->date('date_limite_paiement')->nullable(false)->change();
        });
    }
};
