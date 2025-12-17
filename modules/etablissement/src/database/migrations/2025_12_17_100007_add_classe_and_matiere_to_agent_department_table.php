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
        Schema::table('agent_department', function (Blueprint $table) {
            $table->unsignedBigInteger('classe_id')->nullable()->after('department_id');
            $table->unsignedBigInteger('matiere_id')->nullable()->after('classe_id');

            $table->foreign('classe_id')->references('id')->on('classes')->onDelete('set null');
            $table->foreign('matiere_id')->references('id')->on('matieres')->onDelete('set null');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('agent_department', function (Blueprint $table) {
            $table->dropForeign(['classe_id']);
            $table->dropForeign(['matiere_id']);
            $table->dropColumn(['classe_id', 'matiere_id']);
        });
    }
};

