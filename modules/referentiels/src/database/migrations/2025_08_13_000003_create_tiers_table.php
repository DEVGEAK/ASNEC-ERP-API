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
        Schema::create('tiers', function (Blueprint $table) {
            $table->id();
            $table->string('code_tiers', 20)->unique();
            $table->enum('type', ['CLIENT', 'PROSPECT', 'FOURNISSEUR']);
            $table->enum('type_personne', ['PARTICULIER', 'PROFESSIONNEL', 'ENTREPRISE_BTP']);
            $table->string('raison_sociale', 200);
            $table->string('nom', 100)->nullable();
            $table->string('prenom', 100)->nullable();
            $table->text('adresse');
            $table->string('ville', 100);
            $table->string('code_postal', 10);
            $table->string('pays', 50)->default('Congo');
            $table->string('telephone', 20);
            $table->string('email', 100)->nullable();
            $table->string('siret', 20)->nullable();
            $table->boolean('actif')->default(true);
            $table->string('source', 100)->nullable();
            $table->enum('statut', ['NOUVEAU', 'CONTACTE', 'INTERESSE', 'NEGOCIE', 'PERDU', 'CONVERTI']);
            $table->string('commercial_assigne', 100)->nullable();
            $table->date('date_premier_contact')->nullable();
            $table->date('date_derniere_action')->nullable();
            $table->text('notes')->nullable();
            $table->unsignedBigInteger('created_by')->nullable();
            $table->unsignedBigInteger('updated_by')->nullable();
            $table->unsignedBigInteger('deleted_by')->nullable();
            $table->timestamps();
            $table->softDeletes();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('tiers');
    }
};