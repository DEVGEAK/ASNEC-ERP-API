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
        Schema::create('diagnostique_consultations', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger("pathologie_id")->nullable();
            $table->unsignedBigInteger("consultation_id")->nullable();
            $table->unsignedBigInteger('updated_by')->nullable();
            $table->unsignedBigInteger('created_by')->nullable();
            
            // Champs pour la validation du diagnostic
            $table->enum('statut_examen', ['positif', 'negatif', 'normal', 'anormal', 'indetermine'])->default('indetermine');
            $table->date('date_resultat')->nullable(); // Date du résultat
            $table->text('observations')->nullable(); // Observations générales
            $table->text('recommandations')->nullable(); // Recommandations thérapeutiques
                
            // Gravité et urgence
            $table->enum('gravite', ['legere', 'moderee', 'severe', 'critique'])->nullable();
                
            $table->foreign('pathologie_id')->references('id')->on('pathologies')->onDelete('cascade');
            $table->foreign('consultation_id')->references('id')->on('consultations')->onDelete('cascade');
            $table->foreign("updated_by")->references("id")->on("users")->cascadeOnDelete();
            $table->foreign("created_by")->references("id")->on("users")->cascadeOnDelete();
            
            $table->timestamps();
            $table->softDeletes();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('diagnostique_consultations');
    }
};
