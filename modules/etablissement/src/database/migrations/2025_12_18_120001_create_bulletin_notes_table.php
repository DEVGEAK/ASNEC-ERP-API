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
        Schema::create('bulletin_notes', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('bulletin_id');
            $table->unsignedBigInteger('matiere_id');

            // Snapshot des informations matière (figées)
            $table->string('matiere_libelle', 100);
            $table->decimal('coefficient', 5, 2);

            // Résultats figés
            $table->decimal('moyenne_matiere', 5, 2);
            $table->decimal('moyenne_classe', 5, 2)->nullable();
            $table->decimal('points', 10, 2);

            // Détails des évaluations
            $table->integer('nombre_devoirs')->default(0);
            $table->integer('nombre_compositions')->default(0);
            $table->decimal('moyenne_devoirs', 5, 2)->nullable();
            $table->decimal('moyenne_composition', 5, 2)->nullable();

            // Appréciation par matière (optionnel)
            $table->text('appreciation_matiere')->nullable();

            $table->timestamps();

            // Clés étrangères
            $table->foreign('bulletin_id')->references('id')->on('bulletins')->onDelete('cascade');
            $table->foreign('matiere_id')->references('id')->on('matieres')->onDelete('cascade');

            // Index
            $table->index('bulletin_id');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('bulletin_notes');
    }
};
