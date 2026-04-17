<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (\Illuminate\Support\Facades\DB::connection()->getDatabaseName() === config('database.connections.master.database')) { return; }
        Schema::create('notifications', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained('users')->cascadeOnDelete();
            $table->string('module')->default('crm');
            $table->string('type');
            $table->string('titre');
            $table->text('message')->nullable();
            $table->string('action_url')->nullable();
            $table->string('icon')->default('heroicons:bell');
            $table->string('icon_color')->default('blue');
            $table->unsignedBigInteger('reference_id')->nullable();
            $table->string('reference_type')->nullable();
            $table->string('reference_label')->nullable();
            $table->boolean('lu')->default(false);
            $table->timestamp('lu_at')->nullable();
            $table->timestamps();

            $table->index(['user_id', 'lu']);
            $table->unique(['reference_type', 'reference_id', 'user_id'], 'notif_ref_user_unique');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('notifications');
    }
};
