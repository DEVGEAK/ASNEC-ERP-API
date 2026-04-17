<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        if (\Illuminate\Support\Facades\DB::connection()->getDatabaseName() === config('database.connections.master.database')) { return; }
        // Pour la table articles
        if (Schema::hasTable('articles')) {
            // Si la colonne n'existe pas, l'ajouter
            if (!Schema::hasColumn('articles', 'categorie_prestation_id')) {
                Schema::table('articles', function (Blueprint $table) {
                    // Si l'ancienne colonne existe, ajouter après elle, sinon après description
                    if (Schema::hasColumn('articles', 'categories_bien_service_id')) {
                        $table->unsignedBigInteger('categorie_prestation_id')->nullable()->after('categories_bien_service_id');
                    } else {
                        $table->unsignedBigInteger('categorie_prestation_id')->nullable()->after('description');
                    }
                });
                
                // Si l'ancienne colonne existe, copier les données
                if (Schema::hasColumn('articles', 'categories_bien_service_id')) {
                    try {
                        DB::statement('
                            UPDATE articles a
                            INNER JOIN categories_bien_services cbs ON a.categories_bien_service_id = cbs.id
                            SET a.categorie_prestation_id = cbs.categorie_prestation_id
                            WHERE a.categories_bien_service_id IS NOT NULL
                        ');
                    } catch (\Exception $e) {
                        // Ignore si la table categories_bien_services n'existe pas
                    }
                }
                
                // Rendre NOT NULL si possible (mettre une valeur par défaut si NULL)
                try {
                    // Mettre une valeur par défaut pour les NULL existants
                    $firstCategory = DB::table('categorie_prestations')->first();
                    if ($firstCategory) {
                        DB::statement('UPDATE articles SET categorie_prestation_id = ? WHERE categorie_prestation_id IS NULL', [$firstCategory->id]);
                    }
                    // Rendre NOT NULL
                    DB::statement('ALTER TABLE articles MODIFY categorie_prestation_id BIGINT UNSIGNED NOT NULL');
                } catch (\Exception $e) {
                    // Ignore si des valeurs NULL existent ou si la table n'existe pas
                }
                
                // Ajouter la clé étrangère
                try {
                    Schema::table('articles', function (Blueprint $table) {
                        $table->foreign('categorie_prestation_id', 'articles_cat_prest_fk')
                            ->references('id')
                            ->on('categorie_prestations')
                            ->onDelete('cascade');
                        $table->index('categorie_prestation_id');
                    });
                } catch (\Exception $e) {
                    // Ignore si la clé existe déjà
                }
            }
        }
        
        // Pour la table services
        if (Schema::hasTable('services')) {
            // Si la colonne n'existe pas, l'ajouter
            if (!Schema::hasColumn('services', 'categorie_prestation_id')) {
                Schema::table('services', function (Blueprint $table) {
                    // Si l'ancienne colonne existe, ajouter après elle, sinon après description
                    if (Schema::hasColumn('services', 'categories_bien_service_id')) {
                        $table->unsignedBigInteger('categorie_prestation_id')->nullable()->after('categories_bien_service_id');
                    } else {
                        $table->unsignedBigInteger('categorie_prestation_id')->nullable()->after('description');
                    }
                });
                
                // Si l'ancienne colonne existe, copier les données
                if (Schema::hasColumn('services', 'categories_bien_service_id')) {
                    try {
                        DB::statement('
                            UPDATE services s
                            INNER JOIN categories_bien_services cbs ON s.categories_bien_service_id = cbs.id
                            SET s.categorie_prestation_id = cbs.categorie_prestation_id
                            WHERE s.categories_bien_service_id IS NOT NULL
                        ');
                    } catch (\Exception $e) {
                        // Ignore si la table categories_bien_services n'existe pas
                    }
                }
                
                // Rendre NOT NULL si possible (mettre une valeur par défaut si NULL)
                try {
                    // Mettre une valeur par défaut pour les NULL existants
                    $firstCategory = DB::table('categorie_prestations')->where('type', 'SERVICE')->first();
                    if (!$firstCategory) {
                        $firstCategory = DB::table('categorie_prestations')->first();
                    }
                    if ($firstCategory) {
                        DB::statement('UPDATE services SET categorie_prestation_id = ? WHERE categorie_prestation_id IS NULL', [$firstCategory->id]);
                    }
                    // Rendre NOT NULL
                    DB::statement('ALTER TABLE services MODIFY categorie_prestation_id BIGINT UNSIGNED NOT NULL');
                } catch (\Exception $e) {
                    // Ignore si des valeurs NULL existent ou si la table n'existe pas
                }
                
                // Ajouter la clé étrangère
                try {
                    Schema::table('services', function (Blueprint $table) {
                        $table->foreign('categorie_prestation_id', 'services_cat_prest_fk')
                            ->references('id')
                            ->on('categorie_prestations')
                            ->onDelete('cascade');
                        $table->index('categorie_prestation_id');
                    });
                } catch (\Exception $e) {
                    // Ignore si la clé existe déjà
                }
            }
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        // Pour la table articles
        if (Schema::hasTable('articles') && Schema::hasColumn('articles', 'categorie_prestation_id')) {
            try {
                Schema::table('articles', function (Blueprint $table) {
                    $table->dropForeign('articles_cat_prest_fk');
                    $table->dropIndex(['categorie_prestation_id']);
                    $table->dropColumn('categorie_prestation_id');
                });
            } catch (\Exception $e) {
                // Ignore si la clé n'existe pas
            }
        }
        
        // Pour la table services
        if (Schema::hasTable('services') && Schema::hasColumn('services', 'categorie_prestation_id')) {
            try {
                Schema::table('services', function (Blueprint $table) {
                    $table->dropForeign('services_cat_prest_fk');
                    $table->dropIndex(['categorie_prestation_id']);
                    $table->dropColumn('categorie_prestation_id');
                });
            } catch (\Exception $e) {
                // Ignore si la clé n'existe pas
            }
        }
    }
};
