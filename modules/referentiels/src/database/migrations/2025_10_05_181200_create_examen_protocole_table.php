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
        Schema::create('examen_protocole', function (Blueprint $table) {
            $table->id();
            $table->foreignId('protocole_id')->constrained('protocoles')->onDelete('cascade');
            $table->foreignId('prestation_id')->constrained('prestations')->onDelete('cascade');
            $table->text('renseignements_cliniques')->nullable();
            $table->text('indication')->nullable();
            $table->enum('niveau_priorite', ['NORMAL', 'URGENT', 'TRES_URGENT'])->default('NORMAL');
            $table->integer('ordre')->default(0);
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('examen_protocole');
    }
};
