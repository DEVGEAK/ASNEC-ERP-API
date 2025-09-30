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
        Schema::create('parametres_configuration', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('parametre_analyse_id')->unique();
            $table->string('format_saisie', 50);
            $table->decimal('min_value', 10, 2)->nullable();
            $table->decimal('max_value', 10, 2)->nullable();
            $table->string('masque_saisie', 50)->nullable();
            $table->string('regex_validation', 255)->nullable();
            $table->string('placeholder', 100)->nullable();
            $table->text('aide_saisie')->nullable();
            $table->boolean('obligatoire')->default(true);
            $table->timestamps();

            // Foreign keys
            $table->foreign('parametre_analyse_id')->references('id')->on('parametres_analyse')->onDelete('cascade');

            // Note: Check constraint for min_value < max_value should be handled at application level
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('parametres_configuration');
    }
};