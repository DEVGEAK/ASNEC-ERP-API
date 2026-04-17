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
        Schema::create('services', function (Blueprint $table) {
            $table->id();
            $table->string('code_service', 50)->nullable();
            $table->string('code_service_sys')->unique();
            $table->string('designation', 200)->unique();
            $table->text('description')->nullable();
            $table->unsignedBigInteger('categorie_prestation_id');
            $table->boolean('destine_vente')->default(false);
            $table->boolean('acompte_autorise')->default(true);
            $table->boolean('is_active')->default(true);
            $table->boolean('is_free')->default(false);
            $table->unsignedBigInteger('created_by')->nullable();
            $table->unsignedBigInteger('updated_by')->nullable();
            $table->unsignedBigInteger('deleted_by')->nullable();
            $table->unsignedBigInteger('prestation_id')->nullable();

            $table->foreign('categorie_prestation_id')
                ->references('id')->on('categorie_prestations')
                ->onDelete('cascade');
            
            $table->foreign('prestation_id')
                ->references('id')->on('prestations')
                ->onDelete('set null');

            $table->timestamps();
            $table->softDeletes();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('services');
    }
};

