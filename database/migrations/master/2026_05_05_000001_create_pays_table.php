<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Enrichit la table countries (master) avec population et contours GeoJSON.
 * La table countries elle-même est créée par le module Tenants.
 */
return new class extends Migration
{
    public function up(): void
    {
        $schema = Schema::connection('master');

        if (! $schema->hasTable('countries')) {
            return; // la table sera créée par le module Tenants
        }

        $schema->table('countries', function (Blueprint $table) use ($schema) {
            if (! $schema->hasColumn('countries', 'population')) {
                $table->bigInteger('population')->nullable()->comment('Estimation de la population')->after('flag');
            }
            if (! $schema->hasColumn('countries', 'contours')) {
                $table->json('contours')->nullable()->comment('GeoJSON des contours géographiques')->after('population');
            }
        });
    }

    public function down(): void
    {
        $schema = Schema::connection('master');

        if (! $schema->hasTable('countries')) {
            return;
        }

        $schema->table('countries', function (Blueprint $table) use ($schema) {
            if ($schema->hasColumn('countries', 'contours')) {
                $table->dropColumn('contours');
            }
            if ($schema->hasColumn('countries', 'population')) {
                $table->dropColumn('population');
            }
        });
    }
};
