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
        Schema::create('soin_protocole', function (Blueprint $table) {
            $table->id();
            $table->foreignId('protocole_id')->constrained('protocoles')->onDelete('cascade');
            $table->foreignId('prestation_id')->constrained('prestations')->onDelete('cascade');
            $table->text('instruction_specifique')->nullable();
            $table->integer('frequence_par_jour')->nullable();
            $table->integer('duree_jours')->nullable();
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
        Schema::dropIfExists('soin_protocole');
    }
};
