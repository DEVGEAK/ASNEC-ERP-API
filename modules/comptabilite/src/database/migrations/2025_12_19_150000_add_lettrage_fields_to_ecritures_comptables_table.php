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
        Schema::table('ecritures_comptables', function (Blueprint $table) {
            // Lien avec paiement (si l'écriture provient d'un paiement)
            if (!Schema::hasColumn('ecritures_comptables', 'paiement_id')) {
                $table->unsignedBigInteger('paiement_id')->nullable()->after('facture_id')
                      ->comment('Paiement associé (si générée depuis un paiement)');
            }
            
            // Montant lettré (peut être partiel)
            if (!Schema::hasColumn('ecritures_comptables', 'montant_lettre')) {
                $table->decimal('montant_lettre', 20, 2)->default(0)->after('total_credit')
                      ->comment('Montant de l\'écriture qui a été lettré (0 = non lettré, partiel si < total)');
            }
            
            // Montant non lettré (solde restant)
            if (!Schema::hasColumn('ecritures_comptables', 'montant_non_lettre')) {
                $table->decimal('montant_non_lettre', 20, 2)->default(0)->after('montant_lettre')
                      ->comment('Montant non lettré (solde restant disponible pour lettrage)');
            }
            
            // Statut de lettrage
            if (!Schema::hasColumn('ecritures_comptables', 'statut_lettrage')) {
                $table->enum('statut_lettrage', ['non_lettre', 'partiel', 'lettre'])->default('non_lettre')
                      ->after('montant_non_lettre')
                      ->comment('Statut de lettrage : non_lettre, partiel, lettre');
            }
            
            // Date de lettrage
            if (!Schema::hasColumn('ecritures_comptables', 'date_lettrage')) {
                $table->dateTime('date_lettrage')->nullable()->after('statut_lettrage')
                      ->comment('Date à laquelle l\'écriture a été lettrée (dernière lettrage si partiel)');
            }
        });

        // Ajouter les clés étrangères et index après avoir créé les colonnes
        Schema::table('ecritures_comptables', function (Blueprint $table) {
            // Clé étrangère pour paiement_id
            if (Schema::hasTable('paiements') && Schema::hasColumn('ecritures_comptables', 'paiement_id')) {
                // Vérifier si la clé étrangère n'existe pas déjà
                $foreignKeys = Schema::getConnection()
                    ->getDoctrineSchemaManager()
                    ->listTableForeignKeys('ecritures_comptables');
                
                $hasForeignKey = false;
                foreach ($foreignKeys as $foreignKey) {
                    if ($foreignKey->getColumns() === ['paiement_id']) {
                        $hasForeignKey = true;
                        break;
                    }
                }
                
                if (!$hasForeignKey) {
                    $table->foreign('paiement_id')->references('id')->on('paiements')->nullOnDelete();
                }
            }
            
            // Index
            if (Schema::hasColumn('ecritures_comptables', 'paiement_id')) {
                $table->index('paiement_id');
            }
            if (Schema::hasColumn('ecritures_comptables', 'statut_lettrage')) {
                $table->index('statut_lettrage');
            }
            if (Schema::hasColumn('ecritures_comptables', 'montant_non_lettre')) {
                $table->index('montant_non_lettre');
            }
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('ecritures_comptables', function (Blueprint $table) {
            // Supprimer les clés étrangères d'abord
            if (Schema::hasColumn('ecritures_comptables', 'paiement_id')) {
                $table->dropForeign(['paiement_id']);
            }

            // Supprimer les colonnes
            if (Schema::hasColumn('ecritures_comptables', 'paiement_id')) {
                $table->dropColumn('paiement_id');
            }
            if (Schema::hasColumn('ecritures_comptables', 'montant_lettre')) {
                $table->dropColumn('montant_lettre');
            }
            if (Schema::hasColumn('ecritures_comptables', 'montant_non_lettre')) {
                $table->dropColumn('montant_non_lettre');
            }
            if (Schema::hasColumn('ecritures_comptables', 'statut_lettrage')) {
                $table->dropColumn('statut_lettrage');
            }
            if (Schema::hasColumn('ecritures_comptables', 'date_lettrage')) {
                $table->dropColumn('date_lettrage');
            }
        });
    }
};

