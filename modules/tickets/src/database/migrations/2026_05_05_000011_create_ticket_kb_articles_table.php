<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('ticket_kb_articles', function (Blueprint $table) {
            $table->id();
            $table->string('titre');
            $table->longText('contenu')->nullable();
            $table->foreignId('categorie_id')->nullable()->constrained('ticket_kb_categories')->nullOnDelete();
            $table->enum('statut', ['brouillon', 'publie'])->default('brouillon');
            $table->foreignId('auteur_id')->constrained('users');
            $table->unsignedInteger('vues')->default(0);
            $table->unsignedTinyInteger('utilite')->default(0); // 0-100
            $table->timestamps();
            $table->softDeletes();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('ticket_kb_articles');
    }
};
