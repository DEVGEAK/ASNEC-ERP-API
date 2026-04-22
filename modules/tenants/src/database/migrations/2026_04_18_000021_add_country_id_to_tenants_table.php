<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Cette migration cible la connexion « master », mais le fichier vit dans le module
     * tenants : elle est donc rejouée à chaque provisionnement d’un nouveau tenant
     * (table migrations = base tenant). Sans garde, la 2ᵉ exécution échoue sur
     * « Duplicate column country_id » sur master.tenants.
     */
    public function up(): void
    {
        $schema = Schema::connection('master');

        if ($schema->hasColumn('tenants', 'country_id')) {
            return;
        }

        $schema->table('tenants', function (Blueprint $table) {
            $table->foreignId('country_id')
                ->nullable()
                ->after('country')
                ->constrained('countries')
                ->nullOnDelete();
        });
    }

    public function down(): void
    {
        $schema = Schema::connection('master');

        if (! $schema->hasColumn('tenants', 'country_id')) {
            return;
        }

        $schema->table('tenants', function (Blueprint $table) {
            $table->dropForeign(['country_id']);
            $table->dropColumn('country_id');
        });
    }
};
