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
        Schema::create('programmation_mandats', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger("mandat_id");
            $table->unsignedBigInteger("created_by")->nullable();
            $table->unsignedBigInteger("updated_by")->nullable();
            $table->date('date_programmation');
            $table->decimal('montant', 20, 2)->nullable();
            $table->enum('status_traitement', ['en_attente',
                'programme', 'paye',
                'rejete',
                'reporte'
            ])->default('en_attente');
            $table->string('commentaire')->nullable();

            $table->foreign("created_by")->references("id")->on("users")->onDelete("cascade");
            $table->foreign("updated_by")->references("id")->on("users")->onDelete("cascade");
            $table->foreign("mandat_id")->references("id")->on("mandats")->onDelete("cascade");
            $table->timestamps();
            $table->softDeletes();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('programmation_mandats');
    }
};
