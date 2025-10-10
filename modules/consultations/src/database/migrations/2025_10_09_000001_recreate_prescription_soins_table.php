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
        Schema::dropIfExists('prescription_soins');

        // Recréer la table principale avec plus de détails
        Schema::create('prescription_soins', function (Blueprint $table) {
            $table->id();
            $table->string('code')->unique();
            $table->unsignedBigInteger('prescripteur_id')->nullable();
            $table->unsignedBigInteger('consultation_id')->nullable();
            $table->unsignedBigInteger('reception_id')->nullable();
            $table->dateTime('date_prescription');
            $table->text('instructions')->nullable()->comment('Instructions générales pour les soins');
            $table->enum('niveau_priorite', ['NORMAL', 'URGENT', 'TRES_URGENT'])->default('NORMAL');
            $table->enum('statut_paiement', ['NON_PAYE', 'PARTIEL', 'PAYE', 'GRATUIT'])->default('NON_PAYE');
            $table->enum('statut', [
                'PRESCRIT',
                'EN_ATTENTE',
                'EN_COURS',
                'TERMINE',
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
        Schema::dropIfExists('prescription_soins');
    }
};
