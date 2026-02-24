<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('app_notifications', function (Blueprint $table) {
            $table->id();

            // Destinataire
            $table->unsignedBigInteger('user_id');
            $table->foreign('user_id')->references('id')->on('users')->cascadeOnDelete();

            // Classification
            $table->string('module', 50);        // 'crm', 'rh', 'stock', etc.
            $table->string('type', 100);         // 'rappel_activite_j', 'alerte_stock', etc.

            // Contenu
            $table->string('titre');
            $table->text('message')->nullable();
            $table->string('action_url')->nullable(); // Lien de redirection frontend

            // Apparence
            $table->string('icon', 100)->default('i-heroicons-bell-solid');
            $table->string('icon_color', 30)->default('blue');

            // Référence polymorphique (entité source)
            $table->nullableMorphs('reference'); // reference_id + reference_type
            $table->string('reference_label')->nullable(); // Nom lisible de l'entité

            // État
            $table->boolean('lu')->default(false);
            $table->timestamp('lu_at')->nullable();

            $table->timestamps();

            // Index pour les requêtes fréquentes
            $table->index(['user_id', 'lu']);
            $table->index(['user_id', 'created_at']);
            $table->index(['module', 'type']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('app_notifications');
    }
};
