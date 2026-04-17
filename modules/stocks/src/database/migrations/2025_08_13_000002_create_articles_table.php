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
        Schema::create('articles', function (Blueprint $table) {
            $table->id();
            $table->string('code_article', 50)->nullable();
            $table->string('code_article_sys')->unique();
            $table->string('designation', 200)->unique();
            $table->string('designation_commerciale')->nullable();
            $table->string('modele', 200)->nullable();
            $table->string('marque', 200)->nullable();
            $table->integer('conditionnement')->nullable();
            $table->text('description')->nullable();
            $table->unsignedBigInteger('prestation_id');
            $table->unsignedBigInteger('categorie_prestation_id');
            $table->boolean('destine_vente')->default(false);
            $table->boolean('perissable')->default(false);
            $table->boolean('acompte_autorise')->default(true);
            $table->integer('stock_minimum')->default(0);
            $table->string('unite_mesure', 10)->default('PCS');
            $table->boolean('is_active')->default(true);
            $table->unsignedBigInteger('created_by')->nullable();
            $table->unsignedBigInteger('updated_by')->nullable();
            $table->unsignedBigInteger('deleted_by')->nullable();

            $table->foreign('categorie_prestation_id')
                ->references('id')->on('categorie_prestations')
                ->onDelete('cascade');
            $table->foreign('prestation_id')
                ->references('id')->on('prestations')
                ->onDelete('cascade');

            $table->timestamps();
            $table->softDeletes();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('articles');
    }
};

