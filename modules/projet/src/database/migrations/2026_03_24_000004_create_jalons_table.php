<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (\Illuminate\Support\Facades\DB::connection()->getDatabaseName() === config('database.connections.master.database')) { return; }
        Schema::create('jalons', function (Blueprint $table) {
            $table->id();

            $table->foreignId('projet_id')->constrained('projets')->cascadeOnDelete();
            $table->foreignId('phase_id')->nullable()->constrained('phases')->nullOnDelete();

            $table->string('nom', 255)->comment('Ex: Validation client, Livraison v1');
            $table->text('description')->nullable();
            $table->date('date_cible')->comment('Date à laquelle le jalon doit être atteint');
            $table->date('date_atteinte')->nullable()->comment('Date effective — NULL = non atteint');
            $table->enum('statut', ['en_attente', 'atteint', 'manque'])->default('en_attente');

            $table->timestamps();

            $table->index('projet_id');
            $table->index('phase_id');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('jalons');
    }
};
