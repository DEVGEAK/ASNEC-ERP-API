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
        // Modifier l'ENUM pour ajouter "commandee"
        \Illuminate\Support\Facades\DB::statement("ALTER TABLE factures MODIFY COLUMN status ENUM('en attente', 'commandee', 'validee', 'payée', 'partielle', 'a rembourse') DEFAULT 'en attente'");
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        // Retirer "commandee" de l'ENUM
        \Illuminate\Support\Facades\DB::statement("ALTER TABLE factures MODIFY COLUMN status ENUM('en attente', 'validee', 'payée', 'partielle', 'a rembourse') DEFAULT 'en attente'");
    }
};
