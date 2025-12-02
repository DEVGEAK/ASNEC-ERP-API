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
        if (Schema::hasTable('plan_comptable')) {
            return;
        }

        Schema::create('plan_comptable', function (Blueprint $table) {
            $table->id();
            $table->string('code_plan_comptable_sys', 50)->unique();
            $table->string('code_plan_comptable', 50)->nullable()->unique();
            $table->string('libelle', 255);
            $table->string('code', 50);
            $table->integer('niveau')->default(0);
            $table->string('type', 100)->nullable();
            $table->string('nature', 100)->nullable();
            $table->unsignedBigInteger('modele_plan_comptable_id')->nullable();
            $table->unsignedBigInteger('parent_id')->nullable();
            $table->unsignedBigInteger('categorie_plan_comptable_id')->nullable();
            $table->unsignedBigInteger('version_plan_comptable_id')->nullable();
            $table->unsignedBigInteger('created_by');
            $table->unsignedBigInteger('updated_by')->nullable();
            $table->unsignedBigInteger('deleted_by')->nullable();
            $table->timestamps();
            $table->softDeletes();

            $table->foreign('modele_plan_comptable_id')->references('id')->on('modele_plan_comptable')->onDelete('set null');
            $table->foreign('parent_id')->references('id')->on('plan_comptable')->onDelete('cascade');
            $table->foreign('categorie_plan_comptable_id')->references('id')->on('categorie_plan_comptable')->onDelete('set null');
            $table->foreign('version_plan_comptable_id')->references('id')->on('version_plan_comptable')->onDelete('set null');
            $table->foreign('created_by')->references('id')->on('users')->onDelete('cascade');
            $table->foreign('updated_by')->references('id')->on('users')->onDelete('cascade');
            $table->foreign('deleted_by')->references('id')->on('users')->onDelete('cascade');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('plan_comptable');
    }
};

