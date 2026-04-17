<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (\Illuminate\Support\Facades\DB::connection()->getDatabaseName() === config('database.connections.master.database')) { return; }
        Schema::create('phases', function (Blueprint $table) {
            $table->id();

            $table->foreignId('projet_id')->constrained('projets')->cascadeOnDelete()->comment('FK → projets.id (type=projet ou feuille_route)');
            $table->unsignedBigInteger('responsable_id')->nullable()->comment('FK → users.id');

            $table->string('nom', 255)->comment('Ex: Analyse, Développement, Recette');
            $table->text('description')->nullable();
            $table->smallInteger('ordre')->unsigned()->default(1)->comment('Position dans le projet / feuille de route');
            $table->enum('statut', ['a_venir', 'en_cours', 'terminee', 'bloquee'])->default('a_venir');
            $table->string('couleur', 7)->nullable()->comment('Couleur de la bande timeline');

            $table->date('date_debut_prevue')->nullable();
            $table->date('date_fin_prevue')->nullable();
            $table->date('date_debut_reelle')->nullable();
            $table->date('date_fin_reelle')->nullable();

            $table->timestamps();

            $table->index(['projet_id', 'ordre']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('phases');
    }
};
