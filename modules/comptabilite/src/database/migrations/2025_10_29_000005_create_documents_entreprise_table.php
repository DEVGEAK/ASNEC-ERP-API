<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (\Illuminate\Support\Facades\DB::connection()->getDatabaseName() === config('database.connections.master.database')) { return; }
        Schema::create('documents_entreprise', function (Blueprint $table) {
            $table->id()->comment('Identifiant unique');
            $table->foreignId('entreprise_id')
                ->constrained('entreprises')
                ->cascadeOnDelete()
                ->comment('Reference vers la societe');
            $table->string('type_document', 100)->comment('Type de document: Statuts, Acte constitution, Contrat, etc.');
            $table->string('nom_fichier', 255)->comment('Nom du fichier');
            $table->string('chemin_fichier')->comment('Chemin du fichier stocke');
            $table->string('extension', 10)->comment('Extension du fichier');
            $table->bigInteger('taille')->comment('Taille du fichier en octets');
            $table->text('description')->nullable()->comment('Description du document');
            $table->date('date_document')->nullable()->comment('Date du document');
            $table->date('date_expiration')->nullable()->comment('Date expiration si applicable');
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('documents_entreprise');
    }
};
