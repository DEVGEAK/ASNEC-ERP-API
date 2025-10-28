<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('opportunites', function (Blueprint $table) {
            $table->id();
            $table->string('code_opportunite_sys')->unique();
            $table->string('nom');
            $table->unsignedBigInteger('lead_id')->nullable();
            $table->unsignedBigInteger('client_id')->nullable();
            $table->decimal('montant_estime', 15, 2)->nullable();
            $table->integer('probabilite')->nullable()->comment('Probabilité en pourcentage 0-100');
            $table->date('date_fermeture_prevue')->nullable();
            $table->enum('statut', ['Ouverte', 'Gagnée', 'Perdue', 'Abandonnée'])->default('Ouverte');
            $table->enum('etape', ['Prospection', 'Qualification', 'Proposition', 'Négociation', 'Clôture'])->default('Prospection');
            $table->string('produit_service')->nullable();
            $table->string('source')->nullable();
            $table->text('commentaire')->nullable();
            
            $table->unsignedBigInteger('created_by')->nullable();
            $table->unsignedBigInteger('updated_by')->nullable();
            $table->unsignedBigInteger('delete_by')->nullable();
            
            $table->timestamps();
            $table->softDeletes();
            
            $table->foreign('lead_id')->references('id')->on('leads')->onDelete('set null');
            $table->foreign('client_id')->references('id')->on('tiers')->onDelete('set null');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('opportunites');
    }
};

