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
        Schema::create('documents_strategiques', function (Blueprint $table) {
            $table->id();
            $table->string('code')->unique()->nullable();
            $table->string('titre')->unique();
            $table->string('slug')->nullable();
            $table->text('description')->nullable();
            $table->enum("type", ["PAS", "CTGMOF", "PTAP"])->nullable();
            $table->date('date_initiation')->nullable();
            $table->date('date_prevue_approbation')->nullable();
            $table->text('objectif_principal')->nullable();
            $table->date('date_approbation')->nullable();
            $table->enum('etat', ['prévue', 'brouillon', 'validé'])->default('brouillon');

            $table->unsignedBigInteger("created_by")->nullable();
            $table->unsignedBigInteger("updated_by")->nullable();
            $table->foreignId('parent_id')->nullable()->constrained('documents_strategiques')->onDelete('set null');

            $table->foreign("created_by")
                ->references("id")->on("users")->onDelete("cascade");
            $table->foreign("updated_by")
                ->references("id")->on("users")->onDelete("cascade");

            $table->timestamps();
            $table->softDeletes();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('documents');
    }
};
