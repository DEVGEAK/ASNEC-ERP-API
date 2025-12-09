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
        Schema::create('positions_fiscales', function (Blueprint $table) {
            $table->id();
            $table->string('identifiant', 50)->unique()->comment('Identifiant unique');

            // Références
            $table->foreignId('entreprise_id')->constrained('entreprises')->onDelete('cascade')->comment('Référence vers l\'entreprise');

            // Informations de base
            $table->string('code_position', 20)->comment('NATIONAL, EXPORT, ADMIN_PUBLIQUE, CEMAC, etc.');
            $table->string('libelle', 100)->comment('Nom de la position');
            $table->text('description')->nullable()->comment('Description détaillée');

            // Type et application
            $table->enum('type_position', ['nationale', 'export', 'cemac', 'import', 'intracommunautaire'])->comment('Type de position fiscale');
            $table->boolean('tva_applicable')->default(true)->comment('TVA applicable ou non');
            
            // Contrainte conditionnelle : seulement si la table taux_tva existe
            if (Schema::hasTable('taux_tva')) {
                $table->foreignId('taux_tva_defaut_id')->nullable()->constrained('taux_tva')->onDelete('set null')->comment('Taux de TVA par défaut');
            } else {
                $table->unsignedBigInteger('taux_tva_defaut_id')->nullable()->comment('Taux de TVA par défaut (table taux_tva non disponible)');
            }

            // Paramètres spécifiques
            $table->boolean('auto_liquidation')->default(false)->comment('Auto-liquidation de la TVA');
            $table->text('mention_obligatoire_facture')->nullable()->comment('Mention légale à ajouter');
            $table->text('pays_concernes')->nullable()->comment('Liste des pays concernés (JSON)');

            // État
            $table->boolean('actif')->default(true)->comment('Position active');

            // Audit
            $table->datetime('date_creation')->useCurrent()->comment('Date de création');
            $table->foreignId('cree_par')->nullable()->constrained('users')->onDelete('set null')->comment('Utilisateur créateur');
            $table->datetime('date_modification')->nullable()->comment('Date de modification');
            $table->foreignId('modifie_par')->nullable()->constrained('users')->onDelete('set null')->comment('Utilisateur modificateur');

            $table->timestamps();
            $table->softDeletes();

            // Index
            $table->unique(['code_position', 'entreprise_id']);
            $table->index('entreprise_id');
            $table->index('type_position');
            $table->index('actif');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('positions_fiscales');
    }
};
