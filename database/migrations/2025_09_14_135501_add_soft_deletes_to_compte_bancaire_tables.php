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
        Schema::table('type_compte_bancaires', function (Blueprint $table) {
            $table->softDeletes();
        });

        Schema::table('compte_bancaires', function (Blueprint $table) {
            $table->softDeletes();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('type_compte_bancaires', function (Blueprint $table) {
            $table->dropSoftDeletes();
        });

        Schema::table('compte_bancaires', function (Blueprint $table) {
            $table->dropSoftDeletes();
        });
    }
};
