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
        Schema::create('proposition_hypotheses', function (Blueprint $table) {
            $table->id();
            $table->string('nom');
            $table->foreignId('pathologie_id')->constrained('pathologies')->onDelete('cascade');
            $table->foreignId('assistant_consultation_id')->constrained('assistant_consultations')->onDelete('cascade');
            $table->enum('type_presomption', ['FAIBLE', 'MOYENNE', 'FORTE', 'CONFIRMEE'])->default('MOYENNE');
            $table->decimal('score_seuil', 4, 2)->default(2.00);
            $table->boolean('actif')->default(true);
            $table->softDeletes();
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('proposition_hypotheses');
    }
};
