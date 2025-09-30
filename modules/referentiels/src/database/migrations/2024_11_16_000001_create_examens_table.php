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
        Schema::create('examens', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('prestation_id')->unique();
            $table->string('code', 20)->unique();
            $table->string('libelle', 200);
            $table->unsignedBigInteger('categorie_examen_id');
            $table->string('abreviation', 50)->nullable();
            $table->text('description')->nullable();
            $table->enum('type_examen', ['Simple', 'Composite', 'Calcule', 'Tableau', 'Graphique']);
            $table->integer('delai_rendu_heures')->default(24);
            $table->boolean('a_jeun_requis')->default(false);
            $table->text('instructions_patient')->nullable();
            $table->text('instructions_prelevement')->nullable();
            $table->boolean('necessite_validation_biologiste')->default(true);
            $table->string('template_rapport', 100)->nullable();
            $table->boolean('actif')->default(true);
            $table->unsignedBigInteger('created_by')->nullable();
            $table->unsignedBigInteger('updated_by')->nullable();
            $table->timestamps();
            $table->softDeletes();

            // Foreign keys
            $table->foreign('prestation_id')->references('id')->on('prestations')->onDelete('cascade');
            $table->foreign('categorie_examen_id')->references('id')->on('categorie_examens')->onDelete('cascade');
            $table->foreign('created_by')->references('id')->on('users')->onDelete('set null');
            $table->foreign('updated_by')->references('id')->on('users')->onDelete('set null');

            // Indexes
            $table->index(['actif']);
            $table->index(['type_examen']);
            $table->index(['categorie_examen_id']);
            $table->index(['code']);
            $table->index(['libelle']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('examens');
    }
};