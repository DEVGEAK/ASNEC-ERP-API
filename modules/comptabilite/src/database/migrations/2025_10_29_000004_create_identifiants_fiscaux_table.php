<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (\Illuminate\Support\Facades\DB::connection()->getDatabaseName() === config('database.connections.master.database')) { return; }
        Schema::create('identifiants_fiscaux', function (Blueprint $table) {
            $table->id()->comment('Identifiant unique');
            $table->foreignId('entreprise_id')
                ->constrained('entreprises')
                ->cascadeOnDelete()
                ->comment('Référence vers la société');
            $table->string('type_identifiant', 50)->comment('RCCM, NIF, CNSS, TVA, NIU, etc.');
            $table->string('numero', 100)->comment('Numero identification');
            $table->string('organisme_emetteur', 150)->nullable()->comment('Organisme ayant delivre identifiant');
            $table->date('date_delivrance')->nullable()->comment('Date de delivrance');
            $table->date('date_expiration')->nullable()->comment('Date expiration si applicable');
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('identifiants_fiscaux');
    }
};
