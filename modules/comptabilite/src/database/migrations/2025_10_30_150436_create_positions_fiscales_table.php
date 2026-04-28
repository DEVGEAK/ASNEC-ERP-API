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
            $table->unsignedBigInteger('taux_tva_defaut_id')->nullable()->comment('Taux TVA par défaut');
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
