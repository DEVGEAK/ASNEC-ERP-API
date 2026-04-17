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
        Schema::create('lignes_ecritures_comptables', function (Blueprint $table) {
            $table->id()->comment('Identifiant unique de la ligne d\'écriture');
            
            // Références principales
            $table->foreignId('ecriture_comptable_id')->constrained('ecritures_comptables')->onDelete('cascade')->comment('Écriture comptable parente');
            $table->foreignId('compte_id')->constrained('plan_comptable')->onDelete('restrict')->comment('Compte comptable');
            $table->string('numero_compte', 50)->nullable()->comment('Numéro du compte comptable (code du plan comptable)');
            
            // Montants
            $table->decimal('debit', 15, 2)->default(0)->comment('Montant débit');
            $table->decimal('credit', 15, 2)->default(0)->comment('Montant crédit');
            
            // Informations de la ligne
            $table->string('libelle', 255)->comment('Libellé de la ligne');
            $table->string('reference', 100)->nullable()->comment('Référence (ex: numéro de facture)');
            $table->date('date_ecriture')->comment('Date de l\'écriture');
            
            // Informations supplémentaires
            $table->unsignedBigInteger('taxe_id')->nullable()->comment('ID de la taxe associée (si ligne de taxe)');
            $table->unsignedBigInteger('prestation_id')->nullable()->comment('ID de la prestation associée (si ligne de prestation)');
            $table->text('notes')->nullable()->comment('Notes et commentaires');
            
            // Ordre d'affichage
            $table->integer('ordre')->default(0)->comment('Ordre d\'affichage dans l\'écriture');
            
            // Audit
            $table->unsignedBigInteger('created_by')->nullable()->comment('Utilisateur créateur');
            $table->unsignedBigInteger('updated_by')->nullable()->comment('Utilisateur modificateur');
            
            $table->timestamps();
            $table->softDeletes();
            
            // Index
            $table->index('ecriture_comptable_id');
            $table->index('compte_id');
            $table->index('date_ecriture');
            $table->index('ordre');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('lignes_ecritures_comptables');
    }
};

