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
        Schema::create('methode_analyses', function (Blueprint $table) {
            $table->id('id_methode');
            $table->string('code_methode', 50)->unique();
            $table->string('libelle', 255);
            $table->text('description')->nullable();
            $table->enum('type_analyse', ['hématologie', 'biochimie', 'microbiologie']);
            $table->integer('duree_analyse_minutes')->nullable()->comment('Durée d\'analyse en minutes');
            $table->boolean('actif')->default(true);
            $table->unsignedBigInteger('created_by')->nullable();
            $table->unsignedBigInteger('updated_by')->nullable();
            $table->unsignedBigInteger('deleted_by')->nullable();

            $table->timestamps();
            $table->softDeletes();

            // Index pour améliorer les performances
            $table->index(['actif', 'deleted_at']);
            $table->index('code_methode');
            $table->index('type_analyse');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('methode_analyses');
    }
};