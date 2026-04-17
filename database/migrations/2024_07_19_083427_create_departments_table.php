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
        Schema::create('departments', function (Blueprint $table) {
            $table->id();
            $table->string("code_department_sys")->unique();
            $table->string("code_department")->unique()->nullable();
            $table->string("name")->unique();
            $table->string("slug")->nullable();
            $table->string("adresse")->nullable();
            $table->string("telephone")->nullable();
            $table->string("latitude")->nullable();
            $table->string("longitude")->nullable();
            $table->string("email")->nullable();
            $table->boolean("status")->default(false);
            $table->boolean("visible_acceuil")->default(false);
            $table->boolean("status_system")->default(true);
            $table->enum('type', 
            ['DIRECTION', 
            'SERVICE','UNITE','ASSUREUR','BANQUE','ENTREPOT',
            'PARTENAIRE_PRESCRIPTEUR','CHANTIER'])->default('UNITE');

            $table->enum('type_entrepot', ['CENTRALE', 'RELAIS'])->default('CENTRALE');
            $table->string('ville_entrepot', 100)->nullable();
            $table->date('date_debut_travaux')->nullable();
            $table->date('date_fin_travaux')->nullable();


            $table->text('description')->nullable();
            $table->string('responsable_nom', 100)->nullable();
            $table->integer('pourcentage_partenaire_pres')->nullable();
            $table->string('responsable_telephone', 20)->nullable();
            $table->unsignedBigInteger("parent_id")->nullable();
            $table->unsignedBigInteger("tiers_id")->nullable();
            $table->unsignedBigInteger("entreprise_id")->nullable();
            $table->unsignedBigInteger("created_by")->nullable();
            $table->unsignedBigInteger("updated_by")->nullable();
            $table->unsignedBigInteger("delete_by")->nullable();

            $table->foreign("parent_id")
                ->references("id")->on("departments")->onDelete("cascade");
            // Note: La clé étrangère entreprise_id sera ajoutée dans une migration ultérieure
            // après la création de la table entreprises
            $table->timestamps();
            $table->softDeletes();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('departments');
    }
};
