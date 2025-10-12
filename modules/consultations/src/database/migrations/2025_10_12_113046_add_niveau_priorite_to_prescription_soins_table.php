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
        Schema::table('prescription_soins', function (Blueprint $table) {
            if (!Schema::hasColumn('prescription_soins', 'niveau_priorite')) {
                $table->enum('niveau_priorite', ['NORMAL', 'URGENT', 'TRES_URGENT'])
                    ->default('NORMAL')
                    ->after('instructions');
            }
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('prescription_soins', function (Blueprint $table) {
            if (Schema::hasColumn('prescription_soins', 'niveau_priorite')) {
                $table->dropColumn('niveau_priorite');
            }
        });
    }
};
