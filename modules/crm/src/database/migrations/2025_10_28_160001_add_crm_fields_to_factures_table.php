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
        Schema::table('factures', function (Blueprint $table) {
            $table->date('date_proposition')->nullable()->after('tiers_id');
            $table->integer('duree_validite')->nullable()->comment('Durée de validité en jours')->after('date_proposition');
            $table->foreignId('mode_reglement_id')->nullable()->constrained('modes_reglement')->nullOnDelete()->after('duree_validite');
            $table->date('date_expedition')->nullable()->after('mode_reglement_id');
            $table->date('date_livraison')->nullable()->after('date_expedition');
            $table->text('note_public')->nullable()->after('date_livraison');
            $table->text('note_privee')->nullable()->after('note_public');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('factures', function (Blueprint $table) {
            $table->dropForeign(['mode_reglement_id']);
            $table->dropColumn([
                'date_proposition',
                'duree_validite',
                'mode_reglement_id',
                'date_expedition',
                'date_livraison',
                'note_public',
                'note_privee'
            ]);
        });
    }
};

