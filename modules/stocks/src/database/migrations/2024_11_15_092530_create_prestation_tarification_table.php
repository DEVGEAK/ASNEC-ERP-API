<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        if (\Illuminate\Support\Facades\DB::connection()->getDatabaseName() === config('database.connections.master.database')) { return; }
        Schema::create('prestation_tarification', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger("prestation_id")->nullable();
            $table->unsignedBigInteger("tarification_id")->nullable();
            $table->enum("status", ["active", "expirée", "prochaine"])->default("active");
            $table->enum("type_tarif", ["standard", "vip"])->default("standard");
            $table->date("date_fin")->nullable();

            $table->foreign("prestation_id")->references("id")->on("prestations")->cascadeOnDelete();
            $table->foreign("tarification_id")->references("id")->on("tarifications")->cascadeOnDelete();

            $table->timestamps();
            $table->softDeletes();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('prestation_tarification');
    }
};

