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
        Schema::create('types_prestations_comptables', function (Blueprint $table) {
            $table->id();
            $table->string('code')->unique();
            $table->string('name');
            $table->enum('nature', ['SERVICE', 'ARTICLE']);
            $table->foreignId('compte_vente_id')->nullable()->constrained('plan_comptable')->onDelete('cascade');
            $table->foreignId('compte_achat_id')->nullable()->constrained('plan_comptable')->onDelete('cascade');
            $table->foreignId('compte_stock_id')->nullable()->constrained('plan_comptable')->onDelete('cascade');
            $table->boolean('tva')->default(false);
            $table->timestamps();
            $table->softDeletes();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('types_prestations_comptables');
    }
};
