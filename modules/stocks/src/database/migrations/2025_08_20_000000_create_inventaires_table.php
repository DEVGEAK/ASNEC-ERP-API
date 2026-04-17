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
        Schema::create('inventaires', function (Blueprint $table) {
            $table->id();
            $table->string('code_inventaire', 50)->unique(); // INV-2025-001
            $table->unsignedBigInteger('entrepot_id'); // Obligatoire - un inventaire par entrepôt
            $table->date('date_inventaire');
            $table->date('date_debut_comptage')->nullable();
            $table->date('date_fin_comptage')->nullable();
            $table->enum('statut', ['PLANIFIE', 'EN_COURS', 'TERMINE', 'VALIDE', 'ANNULE'])->default('PLANIFIE');
            $table->enum('type_inventaire', ['COMPLET', 'PARTIEL', 'TOURNANT'])->default('COMPLET');
            $table->text('observations')->nullable();
            $table->integer('nombre_articles_comptes')->default(0);
            $table->integer('nombre_ecarts_detectes')->default(0);
            $table->decimal('valeur_ecart_total', 12, 2)->default(0);
            $table->unsignedBigInteger('created_by');
            $table->unsignedBigInteger('validated_by')->nullable();
            $table->timestamp('validated_at')->nullable();
            $table->timestamps();
            $table->softDeletes();

            // Clés étrangères
            $table->foreign('entrepot_id')->references('id')->on('departments')->onDelete('cascade');
            $table->foreign('created_by')->references('id')->on('users')->onDelete('cascade');
            $table->foreign('validated_by')->references('id')->on('users')->onDelete('set null');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('inventaires');
    }
};