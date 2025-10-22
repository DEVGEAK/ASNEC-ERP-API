<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('suivi_relances_tiers', function (Blueprint $table) {
            $table->unsignedBigInteger('lead_id')->nullable()->after('tiers_id');
            $table->unsignedBigInteger('opportunite_id')->nullable()->after('lead_id');
            
            $table->foreign('lead_id')->references('id')->on('leads')->onDelete('cascade');
            $table->foreign('opportunite_id')->references('id')->on('opportunites')->onDelete('cascade');
        });
    }

    public function down(): void
    {
        Schema::table('suivi_relances_tiers', function (Blueprint $table) {
            $table->dropForeign(['lead_id']);
            $table->dropForeign(['opportunite_id']);
            $table->dropColumn(['lead_id', 'opportunite_id']);
        });
    }
};

