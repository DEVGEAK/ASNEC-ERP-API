<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (\Illuminate\Support\Facades\DB::connection()->getDatabaseName() === config('database.connections.master.database')) { return; }

        Schema::create('releve_bancaire_ecritures', function (Blueprint $table) {
            $table->id();

            $table->foreignId('releve_bancaire_id')->constrained('releves_bancaires')->onDelete('cascade');
            $table->foreignId('ecriture_comptable_id')->constrained('ecritures_comptables')->onDelete('cascade');

            $table->dateTime('date_pointage')->useCurrent();
            $table->foreignId('pointe_par')->nullable()->constrained('users')->onDelete('set null');

            $table->timestamps();

            $table->unique(['releve_bancaire_id', 'ecriture_comptable_id'], 'rbe_releve_ecriture_unique');
            $table->index('releve_bancaire_id');
            $table->index('ecriture_comptable_id');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('releve_bancaire_ecritures');
    }
};
