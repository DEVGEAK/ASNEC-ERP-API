<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::table('commandes', function (Blueprint $table) {
            // Ajouter les nouveaux champs de validation
            $table->unsignedBigInteger('validated_by')->nullable()->after('updated_by');
            $table->timestamp('validated_at')->nullable()->after('validated_by');
            $table->unsignedBigInteger('rejected_by')->nullable()->after('validated_at');
            $table->timestamp('rejected_at')->nullable()->after('rejected_by');
            $table->text('motif_rejet')->nullable()->after('rejected_at');
            $table->unsignedBigInteger('archived_by')->nullable()->after('motif_rejet');
            $table->timestamp('archived_at')->nullable()->after('archived_by');
            
            // Ajouter le nouveau champ état
            $table->enum('etat', ['EN_ATTENTE', 'PARTIELLEMENT_LIVREE', 'LIVREE', 'ANNULEE'])
                  ->default('EN_ATTENTE')
                  ->after('statut');
            
            // Ajouter les contraintes de clé étrangère
            $table->foreign('validated_by')->references('id')->on('users')->onDelete('set null');
            $table->foreign('rejected_by')->references('id')->on('users')->onDelete('set null');
            $table->foreign('archived_by')->references('id')->on('users')->onDelete('set null');
        });
        
        // Migrer les données existantes : statut actuel → nouvel état
        DB::statement("UPDATE commandes SET etat = 
            CASE 
                WHEN statut = 'EN_ATTENTE' THEN 'EN_ATTENTE'
                WHEN statut = 'LIVREE_PARTIELLE' THEN 'PARTIELLEMENT_LIVREE'  
                WHEN statut = 'LIVREE' THEN 'LIVREE'
                WHEN statut = 'ANNULEE' THEN 'ANNULEE'
                ELSE 'EN_ATTENTE'
            END");
        
        // Mettre à jour le statut selon la nouvelle logique
        DB::statement("UPDATE commandes SET statut = 
            CASE 
                WHEN statut = 'CONFIRMEE' THEN 'VALIDEE'
                WHEN statut IN ('EN_ATTENTE', 'LIVREE_PARTIELLE', 'LIVREE', 'ANNULEE') THEN 'BROUILLON'
                ELSE 'BROUILLON'
            END");
        
        // Modifier l'enum du statut pour refléter la nouvelle logique
        DB::statement("ALTER TABLE commandes MODIFY COLUMN statut ENUM('BROUILLON', 'VALIDEE', 'REJETEE', 'ARCHIVEE') DEFAULT 'BROUILLON'");
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('commandes', function (Blueprint $table) {
            // Supprimer les contraintes de clé étrangère
            $table->dropForeign(['validated_by']);
            $table->dropForeign(['rejected_by']);
            $table->dropForeign(['archived_by']);
            
            // Supprimer les nouveaux champs
            $table->dropColumn([
                'validated_by',
                'validated_at', 
                'rejected_by',
                'rejected_at',
                'motif_rejet',
                'archived_by',
                'archived_at',
                'etat'
            ]);
        });
        
        // Restaurer l'ancien enum du statut
        DB::statement("ALTER TABLE commandes MODIFY COLUMN statut ENUM('EN_ATTENTE', 'CONFIRMEE', 'LIVREE_PARTIELLE', 'LIVREE', 'ANNULEE') DEFAULT 'EN_ATTENTE'");
    }
};