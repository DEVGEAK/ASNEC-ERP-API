<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        // Check if code column exists, if not add it
        if (!Schema::hasColumn('factures', 'code')) {
            Schema::table('factures', function (Blueprint $table) {
                $table->string('code')->nullable()->unique()->after('titre');
            });
        }

        // Update status enum to include 'valide'
        DB::statement("ALTER TABLE factures MODIFY COLUMN status ENUM('en attente', 'valide', 'payée', 'partielle', 'a rembourse') DEFAULT 'en attente'");
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('factures', function (Blueprint $table) {
            $table->dropColumn('code');
        });

        // Revert status enum to original values
        DB::statement("ALTER TABLE factures MODIFY COLUMN status ENUM('en attente', 'payée', 'partielle', 'a rembourse') DEFAULT 'en attente'");
    }
};
