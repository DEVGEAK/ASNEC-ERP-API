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
        Schema::table('departments', function (Blueprint $table) {
            $table->enum("type", [
                "accueil_admission",
                "consultations_externes", 
                "urgences_soins_ambulatoires",
                "hospitalisation",
                "services_chirurgicaux",
                "laboratoire_analyses",
                "imagerie_explorations",
                "pharmaceutique",
                "services_specialises",
                "financier_administratif",
                "logistique_support",
                "information_formation",
                "hebergement"
            ])->default("accueil_admission")->after('visible_acceuil');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('departments', function (Blueprint $table) {
            $table->dropColumn('type');
        });
    }
};
