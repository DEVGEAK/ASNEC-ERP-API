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
        Schema::create('compte_bancaires', function (Blueprint $table) {
            $table->id();
            $table->string('code_banque', 20)->nullable();
            $table->string('nom_banque', 100)->nullable();
            $table->string('numero_compte', 50)->nullable();
            $table->string('IBAN', 34)->nullable();
            $table->decimal('solde_actuel', 15, 2);
            $table->decimal('solde_disponible', 15, 2);
            $table->date('date_ouverture');
            $table->date('date_cloture')->nullable();
            $table->string('Statut', 20);
            $table->string('titulaire_principal', 100);
            $table->text('co_titulaires')->nullable();
            $table->string('type_compte', 50);
            $table->decimal('limite_credit', 15, 2)->nullable();
            $table->string('contact_banque', 100)->nullable();
            $table->text('coordonnees_banque')->nullable();

            $table->unsignedBigInteger("created_by")->nullable();
            $table->unsignedBigInteger("updated_by")->nullable();

            $table->foreign("created_by")
                ->references("id")->on("users")->onDelete("cascade");
            $table->foreign("updated_by")
                ->references("id")->on("users")->onDelete("cascade");
            $table->timestamps();
            $table->softDeletes();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('compte_bancaires');
    }
};
