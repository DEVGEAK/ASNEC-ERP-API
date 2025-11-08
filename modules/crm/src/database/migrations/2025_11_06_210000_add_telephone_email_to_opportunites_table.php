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
        Schema::table('opportunites', function (Blueprint $table) {
            if (!Schema::hasColumn('opportunites', 'telephone')) {
                $table->string('telephone', 20)->nullable()->after('description')->comment('Téléphone de l\'opportunité (copié depuis lead ou tiers)');
            }
            if (!Schema::hasColumn('opportunites', 'email')) {
                $table->string('email', 100)->nullable()->after('telephone')->comment('Email de l\'opportunité (copié depuis lead ou tiers)');
            }
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('opportunites', function (Blueprint $table) {
            if (Schema::hasColumn('opportunites', 'email')) {
                $table->dropColumn('email');
            }
            if (Schema::hasColumn('opportunites', 'telephone')) {
                $table->dropColumn('telephone');
            }
        });
    }
};

