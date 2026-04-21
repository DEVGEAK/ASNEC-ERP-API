<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::connection('master')->hasTable('countries')) {
            return;
        }

        Schema::connection('master')->create('countries', function (Blueprint $table) {
            $table->id();
            $table->string('name_fr', 100);
            $table->string('name_en', 100);
            $table->char('iso2', 2)->unique();
            $table->char('iso3', 3)->unique();
            $table->string('phone_prefix', 8);        // ex: "+237"
            $table->char('currency_code', 3)->nullable();
            $table->string('timezone', 60)->nullable();
            $table->decimal('latitude',  10, 6)->nullable();
            $table->decimal('longitude', 10, 6)->nullable();
            $table->string('region', 80)->nullable();  // ex: "Afrique centrale"
            $table->string('flag', 10)->nullable();    // émoji drapeau
            $table->boolean('is_active')->default(true);
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::connection('master')->dropIfExists('countries');
    }
};
