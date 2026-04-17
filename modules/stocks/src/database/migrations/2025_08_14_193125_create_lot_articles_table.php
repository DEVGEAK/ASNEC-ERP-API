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
        Schema::create('lot_articles', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('article_id');
            $table->unsignedBigInteger('entrepot_id');
            $table->string('numero_lot', 100);
            $table->boolean("disponible")->default(false);
            $table->decimal('quantite_physique', 10, 2);
            $table->decimal('quantite_virtuelle', 10, 2);
            $table->decimal('quantite_disponible', 10, 2);
            $table->decimal('quantite_reservee', 10, 2);
            $table->date('date_peremption')->nullable();
            $table->date('date_fabrication')->nullable();
            $table->decimal('prix_achat', 10, 2)->default(0);
            $table->decimal('prix_vente', 10, 2)->default(0);
            
            $table->foreign('article_id')
                ->references('id')->on('articles')
                ->onDelete('cascade');
                
            $table->foreign('entrepot_id')
                ->references('id')->on('departments')
                ->onDelete('cascade');
            
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('lot_articles');
    }
};
