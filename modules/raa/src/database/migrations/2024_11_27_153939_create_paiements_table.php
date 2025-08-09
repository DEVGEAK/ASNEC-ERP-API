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
        Schema::create('paiements', function (Blueprint $table) {
            $table->id();
            $table->string("ref")->nullable()->unique()->index();
            $table->unsignedBigInteger('facture_id')->nullable();
            $table->enum('mode', ['NA','espece', 'cheque', 'virement', 'mobile money'])->default('NA');
            $table->dateTime('date_paiement')->nullable();
            $table->enum("type", ["total", "partiel"])->default("total");
            $table->unsignedBigInteger('created_by')->nullable();
            $table->unsignedBigInteger('updated_by')->nullable();
            $table->timestamps();
            $table->softDeletes();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('paiements');
    }
};
