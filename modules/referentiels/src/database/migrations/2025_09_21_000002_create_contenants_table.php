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
        Schema::create('contenants', function (Blueprint $table) {
            $table->id('id_contenant');
            $table->string('code_contenant', 50)->unique();
            $table->string('libelle', 255);
            $table->enum('type_contenant', ['tube', 'pot', 'flacon']);
            $table->decimal('volume_ml', 8, 2)->nullable()->comment('Volume en millilitres');
            $table->string('couleur_bouchon', 100)->nullable();
            $table->enum('additif', ['EDTA', 'citrate', 'héparine', 'aucun'])->nullable();
            $table->enum('materiau', ['plastique', 'verre']);
            $table->boolean('sterilise')->default(false);
            $table->boolean('actif')->default(true);
            $table->unsignedBigInteger('created_by')->nullable();
            $table->unsignedBigInteger('updated_by')->nullable();
            $table->unsignedBigInteger('deleted_by')->nullable();

            $table->timestamps();
            $table->softDeletes();

            // Index pour améliorer les performances
            $table->index(['actif', 'deleted_at']);
            $table->index('code_contenant');
            $table->index('type_contenant');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('contenants');
    }
};