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
        // Supprimer l'ancienne table
        Schema::dropIfExists('ordonance_consultation');

        // Recréer la table principale ordonnances
        Schema::create('ordonnances', function (Blueprint $table) {
            $table->id();
            $table->string('code')->unique();
            $table->unsignedBigInteger('prescripteur_id')->nullable();
            $table->unsignedBigInteger('consultation_id')->nullable();
            $table->unsignedBigInteger('reception_id')->nullable();
            $table->dateTime('date_prescription');
            $table->text('recommandations')->nullable()->comment('Recommandations générales');
            $table->enum('type_ordonnance', ['STANDARD', 'RENOUVELABLE', 'EXCEPTION'])->default('STANDARD');
            $table->integer('duree_validite_jours')->nullable()->comment('Durée de validité en jours');
            $table->enum('statut_paiement', ['NON_PAYE', 'PARTIEL', 'PAYE', 'GRATUIT'])->default('NON_PAYE');
            $table->enum('statut', [
                'PRESCRIT',
                'VALIDE',
                'DELIVRE_PARTIEL',
                'DELIVRE_TOTAL',
                'EXPIRE',
                'ANNULE'
            ])->default('PRESCRIT');
            $table->unsignedBigInteger('updated_by')->nullable();
            $table->unsignedBigInteger('created_by')->nullable();

            $table->foreign('prescripteur_id')->references('id')->on('agents')->onDelete('set null');
            $table->foreign('consultation_id')->references('id')->on('consultations')->onDelete('cascade');
            $table->foreign('reception_id')->references('id')->on('receptions')->onDelete('cascade');
            $table->foreign("updated_by")->references("id")->on("users")->cascadeOnDelete();
            $table->foreign("created_by")->references("id")->on("users")->cascadeOnDelete();
            $table->timestamps();
            $table->softDeletes();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('ordonnances');
    }
};
