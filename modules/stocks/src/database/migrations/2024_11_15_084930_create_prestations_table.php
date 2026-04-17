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
        Schema::create('prestations', function (Blueprint $table) {
            $table->id();
            $table->string("code_prestation")->unique()->nullable();
            $table->string("name");
            $table->string("designation_commerciale")->nullable();
            $table->string("description")->nullable();
            $table->string("slug")->nullable();
            $table->integer("prix")->nullable();
            $table->integer("prix_achat")->nullable();
            $table->string("type")->nullable();//ARTICLE, SERVICE
            $table->string("tag")->nullable();//EXAMEN, SOIN, MEDICAMENT, PRESTATION
            $table->enum("module", ["HEALTH", "ENTREPRISE"])->nullable();
            $table->unsignedBigInteger("categories_bien_service_id")->nullable();
            $table->boolean("is_active")->default(true);
            $table->boolean("destine_vente")->default(false);
            $table->boolean("acompte_autorise")->default(true);
            $table->unsignedBigInteger("created_by")->nullable();
            $table->unsignedBigInteger("updated_by")->nullable();

            $table->foreign("categories_bien_service_id")->references("id")
                ->on("categories_bien_services")->cascadeOnDelete();
            $table->timestamps();
            $table->softDeletes();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('prestations');
    }
};

