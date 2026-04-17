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
        Schema::create('profils_graphiques', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('examen_prescrit_id');
            $table->string('type_profil', 50); // AA, AS, SS, etc.
            $table->string('image_path', 255)->nullable();
            $table->json('donnees_courbe')->nullable(); // Données de la courbe
            $table->text('interpretation')->nullable();
            $table->boolean('actif')->default(true);
            $table->unsignedBigInteger('created_by')->nullable();
            $table->unsignedBigInteger('updated_by')->nullable();
            $table->timestamps();
            $table->softDeletes();

            // Index et contraintes
            $table->index('examen_prescrit_id');
            $table->index(['examen_prescrit_id', 'type_profil']);
            $table->index(['examen_prescrit_id', 'actif']);

            // Foreign key (examen_prescrit_id pourrait référencer une table examens_prescrits)
            // Commenté car la table de référence pourrait ne pas encore exister
            // $table->foreign('examen_prescrit_id')->references('id')->on('examens_prescrits')->onDelete('cascade');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('profils_graphiques');
    }
};
