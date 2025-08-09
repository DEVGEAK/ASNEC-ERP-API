<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    /*public function up(): void
    {
        Schema::table('paiements', function (Blueprint $table) {
            $table->unsignedBigInteger("bon_caisse_id")->nullable();
            $table->unsignedBigInteger("document_engagement_id")->nullable();
            $table->string("ref")->unique();
            $table->decimal('montant_a_payer', 20, 2)->nullable();
            $table->decimal('montant_paye', 20, 2)->nullable();
            $table->enum("mode_reglement", ["NUMERAIRE", "CHEQUE", "VIREMENT", "NA"])->default('NA');
            $table->enum("statut_paiement", [
                "EN_ATTENTE",
                "NA",
                "PROGRAMME",
                "PAYE",
                "REJETE",
                "EN_INSTANCE"
            ])->default("NA");
        });
    }*/

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('paiements', function (Blueprint $table) {
            //
        });
    }
};
