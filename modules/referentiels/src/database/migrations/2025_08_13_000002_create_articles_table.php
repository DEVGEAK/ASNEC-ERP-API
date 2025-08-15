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
        Schema::create('articles', function (Blueprint $table) {
            $table->id();
            $table->string('code_article', 50)->unique();
            $table->string('designation', 200);
            $table->text('description')->nullable();
            $table->unsignedBigInteger('categorie_id');
            $table->enum('type_usage', ['CHANTIER', 'VENTE']);
            $table->decimal('prix_vente_ht', 10, 2)->nullable();
            $table->decimal('prix_vente_ttc', 10, 2)->nullable();
            $table->integer('stock_minimum')->default(0);
            $table->string('unite_mesure', 10)->default('PCS');
            $table->boolean('actif')->default(true);
            $table->unsignedBigInteger('created_by')->nullable();
            $table->unsignedBigInteger('updated_by')->nullable();
            $table->unsignedBigInteger('deleted_by')->nullable();
            
            $table->foreign('categorie_id')
                ->references('id')->on('categories_articles')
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