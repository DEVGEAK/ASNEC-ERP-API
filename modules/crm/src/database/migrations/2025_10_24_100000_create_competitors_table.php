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
        Schema::create('competitors', function (Blueprint $table) {
            $table->id();
            $table->string('nom_concurrent', 100)->unique()->comment('Nom de l\'entreprise concurrente');
            $table->string('site_web')->nullable()->comment('Site web officiel');
            $table->decimal('prix_moyen', 15, 2)->nullable()->comment('Prix moyen constaté');
            $table->text('forces')->nullable()->comment('Points forts identifiés');
            $table->text('faiblesses')->nullable()->comment('Points faibles identifiés');
            $table->enum('niveau_menace', ['Faible', 'Moyen', 'Élevé', 'Très élevé'])->default('Moyen');
            $table->integer('victoires_total')->default(0)->comment('Nombre de fois où le concurrent a gagné contre nous');
            $table->integer('defaites_total')->default(0)->comment('Nombre de fois où nous avons gagné contre lui');
            $table->decimal('taux_victoire', 5, 2)->nullable()->comment('Pourcentage de victoires du concurrent');
            $table->decimal('montant_perdu_total', 15, 2)->default(0.00)->comment('CA total perdu face à ce concurrent');
            $table->text('argumentaire_contre')->nullable()->comment('Arguments de vente contre ce concurrent');
            $table->date('dernier_benchmark')->nullable()->comment('Date dernière analyse concurrentielle');
            $table->boolean('actif')->default(true);
            // Champs d'audit (créateur et modificateur)
            $table->foreignId('created_by')->nullable()->constrained('users')->onDelete('set null')->comment('Utilisateur qui a créé le concurrent');
            $table->foreignId('updated_by')->nullable()->constrained('users')->onDelete('set null')->comment('Utilisateur qui a modifié le concurrent');
            $table->text('notes')->nullable()->comment('Notes stratégiques');
            $table->timestamps();
            $table->softDeletes();
            
            // Index pour les champs d'audit
            $table->index('created_by', 'idx_competitors_created_by');
            $table->index('updated_by', 'idx_competitors_updated_by');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('competitors');
    }
};

