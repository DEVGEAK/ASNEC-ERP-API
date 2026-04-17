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
        Schema::create('personnes', function (Blueprint $table) {
            $table->id();
            $table->string("nom");
            $table->string("prenom");
            $table->unique(['nom', 'prenom', 'sexe', 'date_naissance'], 'unique_personne');
            $table->string("ref_systeme")->unique()->nullable();
            $table->string("ref_pays")->unique()->nullable();
            $table->date("date_naissance")->nullable();
            $table->string("lieu_naissance")->nullable();
            $table->enum("sexe", ["M", "F"]);
            $table->enum("etat_civil", ["Célibataire", "Concubinage", "Marié(e)", "Veuf(ve)"])->nullable();
            $table->enum("groupe_sanguin", ["A+", "A-", "B+",
                "B-", "AB+", "AB-", "O+", "O-"])->nullable();
            $table->enum("statut_vie", ["en vie", "décédé"])->default("en vie");
            $table->dateTime("date_deces")->nullable();
            $table->string("nom_pere")->nullable();
            $table->string("prenom_pere")->nullable();
            $table->string("nom_mere")->nullable();
            $table->string("prenom_mere")->nullable();
            $table->enum("type_piece_identite", ["CNI",
                "Passeport", "Permis de conduire", "Autre",])->nullable();
            $table->string("numero_piece_identite")->nullable();
            $table->string("image_path")->nullable();
            //$table->text("empreinte")->nullable();
            $table->string("nationnalite")->nullable();
            $table->date("date_delivrance_piece_identite")->nullable();
            $table->date("date_expiration_piece_identite")->nullable();

            $table->timestamps();
            $table->softDeletes();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('personnes');
    }
};
