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
        Schema::table('prestations', function (Blueprint $table) {
            $table->unsignedBigInteger('categorie_prestation_id')->nullable()->after('categories_bien_service_id');
            $table->foreign('categorie_prestation_id')->references('id')->on('categorie_prestations')->onDelete('set null');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('prestations', function (Blueprint $table) {
            $table->dropForeign(['categorie_prestation_id']);
            $table->dropColumn('categorie_prestation_id');
        });
    }
};

