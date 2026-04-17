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
        Schema::create('historique_create_edit', function (Blueprint $table) {
            $table->id();
            $table->text("contenu");
            $table->enum("action", ["CREATION", "EDITION"])->index();
            $table->unsignedBigInteger("patient_id")->nullable();
            $table->unsignedBigInteger("created_by");

            $table->foreign('created_by')->references('id')->on('users');
            //$table->foreign('patient_id')->references('id')->on('patients');
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('historique_create_edit');
    }
};
