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
        Schema::table('examen_type_prelevement_contenant', function (Blueprint $table) {
            // Ajouter les contraintes de clés étrangères après création des tables référencées
            $table->foreign('type_prelevement_id')
                ->references('id')->on('type_prelevements')
                ->onDelete('cascade');

            $table->foreign('contenant_id')
                ->references('id_contenant')->on('contenants')
                ->onDelete('cascade');

            $table->foreign('created_by')
                ->references('id')->on('users')
                ->onDelete('set null');

            $table->foreign('updated_by')
                ->references('id')->on('users')
                ->onDelete('set null');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('examen_type_prelevement_contenant', function (Blueprint $table) {
            $table->dropForeign(['type_prelevement_id']);
            $table->dropForeign(['contenant_id']);
            $table->dropForeign(['created_by']);
            $table->dropForeign(['updated_by']);
        });
    }
};


