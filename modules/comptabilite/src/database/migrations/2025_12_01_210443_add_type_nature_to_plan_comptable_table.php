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
        Schema::table('plan_comptable', function (Blueprint $table) {
            if (!Schema::hasColumn('plan_comptable', 'type')) {
                $table->string('type', 100)->nullable()->after('niveau');
            }
            if (!Schema::hasColumn('plan_comptable', 'nature')) {
                $table->string('nature', 100)->nullable()->after('type');
            }
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('plan_comptable', function (Blueprint $table) {
            if (Schema::hasColumn('plan_comptable', 'type')) {
                $table->dropColumn('type');
            }
            if (Schema::hasColumn('plan_comptable', 'nature')) {
                $table->dropColumn('nature');
            }
        });
    }
};
