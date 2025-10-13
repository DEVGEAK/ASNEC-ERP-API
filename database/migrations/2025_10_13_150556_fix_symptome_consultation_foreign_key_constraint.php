<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        // Supprimer l'ancienne contrainte de clé étrangère incorrecte
        Schema::table('symptome_consultation', function (Blueprint $table) {
            $table->dropForeign(['symptome_id']);
        });

        // Ajouter la nouvelle contrainte de clé étrangère correcte
        Schema::table('symptome_consultation', function (Blueprint $table) {
            $table->foreign('symptome_id')->references('id')->on('symptomes')->onDelete('cascade');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        // Supprimer la contrainte correcte
        Schema::table('symptome_consultation', function (Blueprint $table) {
            $table->dropForeign(['symptome_id']);
        });

        // Remettre l'ancienne contrainte incorrecte
        Schema::table('symptome_consultation', function (Blueprint $table) {
            $table->foreign('symptome_id')->references('id')->on('plaintes')->onDelete('cascade');
        });
    }
};
