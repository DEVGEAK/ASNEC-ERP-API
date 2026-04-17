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
        Schema::create('opportunite_contacts', function (Blueprint $table) {
            $table->id();
            $table->foreignId('opportunite_id')->constrained('opportunites')->onDelete('cascade');
            $table->string('nom', 100);
            $table->string('prenom', 100);
            $table->string('email');
            $table->string('telephone', 20)->nullable();
            $table->string('fonction', 100)->nullable();
            $table->boolean('principal')->default(false);
            
            // Audit
            $table->unsignedBigInteger('created_by')->nullable();
            $table->unsignedBigInteger('updated_by')->nullable();
            
            $table->timestamps();
            
            // Index
            $table->index('opportunite_id');
            $table->index('principal');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('opportunite_contacts');
    }
};

