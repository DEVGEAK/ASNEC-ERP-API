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
        Schema::create('prescription_examens', function (Blueprint $table) {
            $table->id();
            $table->string('code')->unique();
            $table->unsignedBigInteger('prescripteur_id')->nullable();
            $table->string('prescripteur')->nullable();
            $table->string('telephone_prescripteur')->nullable();
            $table->unsignedBigInteger('consultation_id')->nullable();
            $table->unsignedBigInteger('reception_id')->nullable();
            $table->dateTime('date_prescription');
            $table->text('renseignements_cliniques')->nullable();
            $table->text('diagnostic_provisoire')->nullable();
            $table->text('traitement_en_cours')->nullable();
            $table->enum('niveau_priorite', ['NORMAL', 'URGENT', 'TRES_URGENT'])->default('NORMAL');
            $table->enum('statut_paiement', ['NON_PAYE', 'PARTIEL', 'PAYE', 'GRATUIT', 'PREFERENCE_EXTERIEUR'])->default('NON_PAYE');
            $table->enum('statut', [
                'ENREGISTREE',
                'VALIDEE',
                'EN_ATTENTE_PRELEVEMENT',
                'PRELEVEMENT_EFFECTUE',
                'EN_COURS_ANALYSE',
                'TERMINEE',
                'ANNULEE'
            ])->default('ENREGISTREE')->comment('État d\'avancement de la demande');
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
        Schema::dropIfExists('prescription_examens');
    }
};
