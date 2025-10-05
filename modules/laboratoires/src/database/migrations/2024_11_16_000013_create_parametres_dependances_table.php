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
        Schema::create('parametres_dependances', function (Blueprint $table) {
            $table->id();

            // Paramètres
            $table->unsignedBigInteger('parametre_source_id')->comment('Paramètre déclencheur');
            $table->unsignedBigInteger('parametre_cible_id')->comment('Paramètre dépendant');

            // Type dépendance
            $table->enum('type_dependance', ['Conditionnelle', 'Calcul', 'Validation', 'Affichage']);

            // Condition activation
            $table->text('condition_activation')->nullable()->comment('Expression logique (ex: valeur = "Culture positive")');

            // Informations
            $table->text('message_info')->nullable()->comment('Message pour utilisateur');

            // Comportement
            $table->boolean('obligatoire_si_actif')->default(false);
            $table->boolean('masquer_si_inactif')->default(false);

            // Ordre
            $table->integer('ordre')->default(1);

            // Gestion
            $table->boolean('actif')->default(true);

            // Audit
            $table->timestamps();

            // Foreign keys
            $table->foreign('parametre_source_id')->references('id')->on('parametres_analyse')->onDelete('cascade');
            $table->foreign('parametre_cible_id')->references('id')->on('parametres_analyse')->onDelete('cascade');

            // Indexes
            $table->index(['parametre_source_id']);
            $table->index(['parametre_cible_id']);
            $table->index(['type_dependance']);
            $table->index(['ordre']);
            $table->index(['actif']);

            // Unique constraint
            $table->unique(['parametre_source_id', 'parametre_cible_id', 'type_dependance'], 'unique_param_dep');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('parametres_dependances');
    }
};
