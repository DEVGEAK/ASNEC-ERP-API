<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (\Illuminate\Support\Facades\DB::connection()->getDatabaseName() === config('database.connections.master.database')) { return; }
        Schema::create('projets_membres', function (Blueprint $table) {
            $table->id();

            $table->foreignId('projet_id')->constrained('projets')->cascadeOnDelete()->comment('FK → projets.id (type=projet uniquement)');
            $table->unsignedBigInteger('user_id')->comment('FK → users.id');

            $table->enum('role', ['chef_projet', 'membre', 'observateur', 'client'])->default('membre');
            $table->date('date_ajout')->nullable();
            $table->date('date_retrait')->nullable()->comment('NULL = encore actif');

            $table->timestamps();

            $table->unique(['projet_id', 'user_id'], 'projets_membres_unique');
            $table->index('user_id');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('projets_membres');
    }
};
