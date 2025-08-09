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
        Schema::create('element_documents', function (Blueprint $table) {
            $table->id();
            $table->string('code')->unique()->nullable();
            $table->string('titre');
            $table->string('slug')->nullable();
            $table->text('description')->nullable();
            $table->date('date_prevue_debu')->nullable();
            $table->date('date_prevue_fin')->nullable();
            $table->date('date_fin')->nullable();
            $table->enum("type", ["AXE", "ACTION", "OBJECTIF"])->nullable();
            $table->enum('etat', ['prévue', 'réalisée'])->default('prévue');

            $table->unsignedBigInteger("documents_strategique_id")->nullable();
            $table->unsignedBigInteger("responsable_id")->nullable();
            $table->unsignedBigInteger("department_id")->nullable();
            $table->unsignedBigInteger("parent_id")->nullable();
            $table->decimal('budget_estime', 15, 2)->nullable();

            $table->foreign("documents_strategique_id")
                ->references("id")->on("documents_strategiques")->onDelete("cascade");
            $table->foreign("responsable_id")
                ->references("id")->on("agents")->onDelete("cascade");
            $table->foreign("department_id")
                ->references("id")->on("departments")->onDelete("cascade");
            $table->foreign("parent_id")
                ->references("id")->on("element_documents")->onDelete("cascade");
            $table->timestamps();
            $table->softDeletes();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('element_documents');
    }
};
