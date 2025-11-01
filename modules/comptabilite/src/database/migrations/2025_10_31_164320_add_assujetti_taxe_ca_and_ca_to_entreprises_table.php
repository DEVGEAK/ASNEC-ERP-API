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
        Schema::table('entreprises', function (Blueprint $table) {
            $table->boolean('assujetti_taxe_ca')->default(false)->after('assujetti_tva')->comment('Assujetti à la taxe sur le chiffre d\'affaires');
            $table->decimal('ca', 15, 2)->nullable()->after('assujetti_taxe_ca')->comment('Chiffre d\'affaires');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('entreprises', function (Blueprint $table) {
            $table->dropColumn(['assujetti_taxe_ca', 'ca']);
        });
    }
};
