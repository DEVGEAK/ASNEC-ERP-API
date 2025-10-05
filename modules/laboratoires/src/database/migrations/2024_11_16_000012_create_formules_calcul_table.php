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
        Schema::create('formules_calcul', function (Blueprint $table) {
            $table->id();

            // Lien paramètre résultat
            $table->unsignedBigInteger('parametre_analyse_id')->comment('Paramètre qui sera calculé');

            // Formule
            $table->string('nom_formule', 100);
            $table->text('expression_calcul')->comment('Expression mathématique');

            // Variables requises
            $table->json('variables_requises')->comment('["age", "poids", "creat_serum", "sexe"]');

            // Description
            $table->text('description')->nullable();
            $table->string('reference_bibliographique', 255)->nullable();

            // Résultat
            $table->string('unite_resultat', 20)->nullable();
            $table->integer('nombre_decimales')->default(2);

            // Ordre exécution
            $table->integer('ordre_execution')->default(1)->comment('Pour calculs en cascade');

            // Condition
            $table->text('condition_execution')->nullable()->comment('Quand appliquer la formule');

            // Gestion
            $table->boolean('actif')->default(true);

            // Audit
            $table->timestamps();

            // Foreign keys
            $table->foreign('parametre_analyse_id')->references('id')->on('parametres_analyse')->onDelete('cascade');

            // Indexes
            $table->index(['parametre_analyse_id']);
            $table->index(['ordre_execution']);
            $table->index(['actif']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('formules_calcul');
    }
};
