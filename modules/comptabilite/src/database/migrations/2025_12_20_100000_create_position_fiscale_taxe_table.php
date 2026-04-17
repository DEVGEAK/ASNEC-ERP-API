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
        Schema::create('position_fiscale_taxe', function (Blueprint $table) {
            $table->id();
            $table->foreignId('position_fiscale_id')
                ->constrained('positions_fiscales')
                ->onDelete('cascade')
                ->comment('Position fiscale (NATIONAL, EXPORT, CEMAC, etc.)');
            
            $table->foreignId('taxe_id')
                ->constrained('taxes')
                ->onDelete('cascade')
                ->comment('Taxe concernée (TVA, CA, etc.)');
            
            // Clé étrangère vers pays (conditionnelle car la table peut être dans un autre module)
            if (Schema::hasTable('pays')) {
                $table->foreignId('pays_id')
                    ->nullable()
                    ->constrained('pays')
                    ->onDelete('cascade')
                    ->comment('Pays concerné (NULL = applicable tous pays, sinon spécifique au pays)');
            } else {
                $table->unsignedBigInteger('pays_id')
                    ->nullable()
                    ->comment('Pays concerné (NULL = applicable tous pays, sinon spécifique au pays)');
            }
            
            $table->boolean('est_applicable')
                ->default(true)
                ->comment('La taxe est-elle applicable ?');
            
            $table->decimal('taux_specifique', 5, 2)
                ->nullable()
                ->comment('Taux spécifique si différent du taux normal');
            
            $table->timestamps();
            
            // Contrainte unique : une position fiscale + une taxe + un pays = unique
            $table->unique(['position_fiscale_id', 'taxe_id', 'pays_id'], 'unique_position_taxe_pays');
            
            // Index pour améliorer les performances
            $table->index('position_fiscale_id');
            $table->index('taxe_id');
            $table->index('pays_id');
            $table->index('est_applicable');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('position_fiscale_taxe');
    }
};

