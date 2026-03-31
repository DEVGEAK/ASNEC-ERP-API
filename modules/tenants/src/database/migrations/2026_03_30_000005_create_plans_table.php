<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::connection('master')->hasTable('plans')) {
            return;
        }

        Schema::connection('master')->create('plans', function (Blueprint $table) {
            $table->id();
            $table->string('name')->comment('Nom commercial du plan.');
            $table->string('code', 100)->unique()->comment('Code technique du plan.');
            $table->text('description')->nullable()->comment('Description commerciale du plan.');
            $table->enum('billing_cycle', ['monthly', 'yearly', 'one_time', 'custom'])->default('monthly');
            $table->decimal('price', 12, 2)->default(0)->comment('Prix catalogue du plan.');
            $table->string('currency_code', 3)->default('XOF')->comment('Devise de facturation.');
            $table->unsignedSmallInteger('max_visible_modules')->nullable()->comment('Nombre maximum de modules visibles.');
            $table->unsignedInteger('max_users')->nullable()->comment('Limite indicative d utilisateurs.');
            $table->json('features')->nullable()->comment('Capacites declaratives du plan.');
            $table->boolean('is_active')->default(true)->comment('Permet de masquer le plan du catalogue.');
            $table->unsignedSmallInteger('sort_order')->default(0);
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::connection('master')->dropIfExists('plans');
    }
};
