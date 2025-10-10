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
        Schema::create('proposition_hypothese_symptome', function (Blueprint $table) {
            $table->id();
            $table->foreignId('proposition_hypothese_id')->constrained('proposition_hypotheses')->onDelete('cascade');
            $table->foreignId('symptome_id')->constrained('symptomes')->onDelete('cascade');
            $table->decimal('poids', 3, 2)->default(1.00);
            $table->boolean('presence_obligatoire')->default(false);
            $table->integer('ordre_importance')->default(0);
            $table->text('commentaire')->nullable();
            $table->timestamps();

            $table->unique(['proposition_hypothese_id', 'symptome_id'], 'prop_hyp_symp_unique');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('proposition_hypothese_symptome');
    }
};
