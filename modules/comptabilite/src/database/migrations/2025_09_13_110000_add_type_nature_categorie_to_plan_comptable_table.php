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
        Schema::table('modele_plan_comptable', function (Blueprint $table) {
            $table->string('type', 100)->nullable()->after('niveau');
            $table->string('nature', 100)->nullable()->after('type');
            $table->unsignedBigInteger('categorie_plan_comptable_id')->nullable()->after('nature');

            $table->foreign('categorie_plan_comptable_id')->references('id')->on('categorie_plan_comptable')->onDelete('cascade');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('modele_plan_comptable', function (Blueprint $table) {
            $table->dropForeign(['categorie_plan_comptable_id']);
            $table->dropColumn(['type', 'nature', 'categorie_plan_comptable_id']);
        });
    }
};

