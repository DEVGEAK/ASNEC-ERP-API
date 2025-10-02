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
        Schema::table('protocoles_examens', function (Blueprint $table) {
            // Ajouter les champs manquants selon votre spécification
            $table->string('type_protocole', 50)->nullable()->after('examen_id'); // Prélèvement, Préparation, Interprétation
            $table->text('instructions')->nullable()->after('description');
            $table->integer('ordre')->nullable()->after('instructions');

            // Index pour optimiser les requêtes
            $table->index(['examen_id', 'type_protocole']);
            $table->index(['examen_id', 'ordre']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('protocoles_examens', function (Blueprint $table) {
            $table->dropIndex(['examen_id', 'type_protocole']);
            $table->dropIndex(['examen_id', 'ordre']);
            $table->dropColumn(['type_protocole', 'instructions', 'ordre']);
        });
    }
};
