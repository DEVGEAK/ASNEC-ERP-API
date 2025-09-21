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
        Schema::create('type_prelevements', function (Blueprint $table) {
            $table->id();
            $table->string('code_type', 50)->unique();
            $table->string('libelle', 255);
            $table->text('description')->nullable();
            $table->integer('duree_conservation')->nullable()->comment('Durée de conservation en jours');
            $table->text('instructions_prelevement')->nullable();
            $table->boolean('actif')->default(true);
            $table->unsignedBigInteger('created_by')->nullable();
            $table->unsignedBigInteger('updated_by')->nullable();
            $table->unsignedBigInteger('deleted_by')->nullable();

            $table->timestamps();
            $table->softDeletes();

            // Index pour améliorer les performances
            $table->index(['actif', 'deleted_at']);
            $table->index('code_type');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('type_prelevements');
    }
};