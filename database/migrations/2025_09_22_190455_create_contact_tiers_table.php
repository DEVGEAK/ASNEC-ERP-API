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
        Schema::create('contact_tiers', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('tiers_id');
            $table->string('nom', 100);
            $table->string('telephone', 20)->nullable();
            $table->text('adresse')->nullable();
            $table->string('fonction', 100)->nullable();
            $table->text('note')->nullable();
            $table->boolean('contact_principal')->default(false);
            $table->unsignedBigInteger('created_by')->nullable();
            $table->unsignedBigInteger('updated_by')->nullable();
            $table->timestamps();

            // Clés étrangères
            $table->foreign('tiers_id')->references('id')->on('tiers')->onDelete('cascade');
            $table->foreign('created_by')->references('id')->on('users')->onDelete('set null');
            $table->foreign('updated_by')->references('id')->on('users')->onDelete('set null');

            // Index pour optimiser les recherches
            $table->index('tiers_id');
            $table->index(['tiers_id', 'contact_principal']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('contact_tiers');
    }
};
