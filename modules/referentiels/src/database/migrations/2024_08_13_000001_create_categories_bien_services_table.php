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
        Schema::create('categories_bien_services', function (Blueprint $table) {
            $table->id();
            $table->string("code_categories_bien_service_sys")->unique();
            $table->string('code_categories_bien_service', 20)->nullable();
            $table->unsignedBigInteger("parent_id")->nullable();
            $table->unsignedBigInteger("categorie_prestation_id")->nullable();
            $table->string('libelle', 100)->unique();
            $table->string('tag', 100)->nullable();
            $table->enum('type', ['BIEN', 'SERVICE'])->default('BIEN');
            $table->text('description')->nullable();
            $table->unsignedBigInteger('created_by')->nullable();
            $table->unsignedBigInteger('updated_by')->nullable();
            $table->boolean('actif')->default(true);
            $table->unsignedBigInteger('deleted_by')->nullable();
            $table->timestamps();
            $table->softDeletes();
            
            $table->foreign("parent_id")->references("id")->on("categories_bien_services")->cascadeOnDelete();
            $table->foreign("categorie_prestation_id")->references("id")->on("categorie_prestations")->cascadeOnDelete();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('categories_bien_services');
    }
};
