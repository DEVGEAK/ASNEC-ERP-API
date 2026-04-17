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
        Schema::create('entrees', function (Blueprint $table) {
            $table->id();
            $table->string('code_entree', 50)->unique();
            $table->date('date_entree');
            $table->unsignedBigInteger('entrepot_id');
            $table->unsignedBigInteger('fournisseur_id')->nullable();
            $table->enum('type_entree', ['ACHAT', 'RETOUR_CHANTIER', 'TRANSFERT', 'AJUSTEMENT', 'RECEPTION_COMMANDE', 'AUTRE']);
            $table->unsignedBigInteger('commande_id')->nullable();
            $table->string('numero_bon_livraison', 100)->nullable();
            $table->enum('statut', ['BROUILLON', 'VALIDEE', 'ANNULEE'])->default('BROUILLON');
            $table->text('observations')->nullable();
            $table->unsignedBigInteger('created_by');
            $table->unsignedBigInteger('validated_by')->nullable();
            $table->timestamp('validated_at')->nullable();
            $table->timestamps();
            $table->softDeletes();

            $table->foreign('entrepot_id')->references('id')->on('departments')->onDelete('cascade');
            $table->foreign('fournisseur_id')->references('id')->on('tiers')->onDelete('set null');
            $table->foreign('commande_id')->references('id')->on('commandes')->onDelete('set null'); // Lien corrigé
            $table->foreign('created_by')->references('id')->on('users')->onDelete('cascade');
            $table->foreign('validated_by')->references('id')->on('users')->onDelete('set null');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('entrees');
    }
};
