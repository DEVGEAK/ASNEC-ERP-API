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
        if (\Illuminate\Support\Facades\DB::connection()->getDatabaseName() === config('database.connections.master.database')) { return; }
        Schema::create('rappels', function (Blueprint $table) {
            $table->id();
            
            // Lié à un événement
            $table->foreignId('evenement_agenda_id')
                  ->constrained('evenements_agenda')
                  ->onDelete('cascade');
            
            // Type de rappel
            $table->enum('type', ['email', 'notification', 'sms'])->default('notification');
            
            // Quand envoyer
            $table->integer('minutes_avant'); // 15, 30, 60, 1440 (1 jour), etc.
            $table->dateTime('date_envoi_prevue');
            
            // Statut
            $table->boolean('envoye')->default(false);
            $table->dateTime('date_envoi')->nullable();
            
            // Destinataires
            $table->json('destinataires'); // User IDs ou emails
            
            // Message personnalisé
            $table->text('message')->nullable();
            
            $table->timestamps();
            
            // Index
            $table->index(['date_envoi_prevue', 'envoye']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('rappels');
    }
};

