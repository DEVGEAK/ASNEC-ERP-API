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
        Schema::create('patients', function (Blueprint $table) {
            $table->id();
            $table->foreignId('personne_id')->constrained('personnes')->onDelete('cascade');
            $table->string('nip')->nullable();
            $table->enum("religion", ["Christianisme", "Islam", "Religions traditionnelles africaines", "Hindouisme", "Bouddhisme", "Judaïsme", "Athéisme", "Autre"])
                ->nullable();
            $table->enum("niveau_etudes", ["Primaire", "Secondaire",
                "Universitaire", "Néant"])->nullable();
            $table->text('adresse')->nullable();
            $table->string('telephone')->nullable();
            $table->string('telephone2')->nullable();
            $table->unsignedBigInteger("created_by")->nullable();
            $table->unsignedBigInteger("updated_by")->nullable();
            $table->string('email')->nullable();
            $table->string('urgence_circonstance')->nullable();
            $table->date('urgence_date_arrivee')->nullable();
            $table->boolean('urgence')->default(false);
            $table->unsignedBigInteger('profession_id')->nullable();

            $table->timestamps();
            $table->softDeletes();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('patients');
    }
};
