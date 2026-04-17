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
        Schema::create('mouvements', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('article_id');
            $table->unsignedBigInteger('entrepot_id');
            $table->enum('type_mouvement', ['ENTREE', 'SORTIE', 'TRANSFERT', 'AJUSTEMENT']);
            $table->decimal('quantite', 10, 2)->default(0);
            $table->string('numero_lot')->nullable();
            $table->decimal('stock_avant', 10, 2)->default(0);
            $table->decimal('stock_apres', 10, 2)->default(0);
            $table->datetime('date_mouvement');
            $table->string('reference_mouvement')->nullable();
            $table->string('reference_type')->nullable();
            $table->unsignedBigInteger('reference_id')->nullable();
            $table->unsignedBigInteger('created_by');

            $table->foreign('article_id')
                ->references('id')->on('articles')
                ->onDelete('cascade');

            $table->foreign('entrepot_id')
                ->references('id')->on('departments')
                ->onDelete('cascade');

            $table->foreign('created_by')
                ->references('id')->on('users')
                ->onDelete('cascade');

            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('mouvements');
    }
};
