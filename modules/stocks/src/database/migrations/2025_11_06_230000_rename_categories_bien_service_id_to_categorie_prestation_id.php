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
        // Renommer dans la table articles
        if (Schema::hasTable('articles') && Schema::hasColumn('articles', 'categories_bien_service_id')) {
            // Ajouter la colonne categorie_prestation_id si elle n'existe pas
            if (!Schema::hasColumn('articles', 'categorie_prestation_id')) {
                Schema::table('articles', function (Blueprint $table) {
                    $table->unsignedBigInteger('categorie_prestation_id')->nullable()->after('categories_bien_service_id');
                });
            }
            
            // Copier les données via la relation CategoryBienService
            DB::statement('
                UPDATE articles a
                INNER JOIN categories_bien_services cbs ON a.categories_bien_service_id = cbs.id
                SET a.categorie_prestation_id = cbs.categorie_prestation_id
                WHERE a.categories_bien_service_id IS NOT NULL
            ');
            
            // Supprimer l'ancienne clé étrangère
            try {
                DB::statement('ALTER TABLE articles DROP FOREIGN KEY articles_categories_bien_service_id_foreign');
            } catch (\Exception $e) {
                // Ignore si la clé n'existe pas
            }
            
            // Supprimer l'ancienne colonne
            Schema::table('articles', function (Blueprint $table) {
                $table->dropColumn('categories_bien_service_id');
            });
            
            // Rendre categorie_prestation_id NOT NULL
            DB::statement('ALTER TABLE articles MODIFY categorie_prestation_id BIGINT UNSIGNED NOT NULL');
            
            // Ajouter la nouvelle clé étrangère
            Schema::table('articles', function (Blueprint $table) {
                $table->foreign('categorie_prestation_id', 'articles_cat_prest_fk')
                    ->references('id')
                    ->on('categorie_prestations')
                    ->onDelete('cascade');
                $table->index('categorie_prestation_id');
            });
        }
        
        // Renommer dans la table services
        if (Schema::hasTable('services') && Schema::hasColumn('services', 'categories_bien_service_id')) {
            // Ajouter la colonne categorie_prestation_id si elle n'existe pas
            if (!Schema::hasColumn('services', 'categorie_prestation_id')) {
                Schema::table('services', function (Blueprint $table) {
                    $table->unsignedBigInteger('categorie_prestation_id')->nullable()->after('categories_bien_service_id');
                });
            }
            
            // Copier les données via la relation CategoryBienService
            DB::statement('
                UPDATE services s
                INNER JOIN categories_bien_services cbs ON s.categories_bien_service_id = cbs.id
                SET s.categorie_prestation_id = cbs.categorie_prestation_id
                WHERE s.categories_bien_service_id IS NOT NULL
            ');
            
            // Supprimer l'ancienne clé étrangère
            try {
                DB::statement('ALTER TABLE services DROP FOREIGN KEY services_categories_bien_service_id_foreign');
            } catch (\Exception $e) {
                // Ignore si la clé n'existe pas
            }
            
            // Supprimer l'ancienne colonne
            Schema::table('services', function (Blueprint $table) {
                $table->dropColumn('categories_bien_service_id');
            });
            
            // Rendre categorie_prestation_id NOT NULL
            DB::statement('ALTER TABLE services MODIFY categorie_prestation_id BIGINT UNSIGNED NOT NULL');
            
            // Ajouter la nouvelle clé étrangère
            Schema::table('services', function (Blueprint $table) {
                $table->foreign('categorie_prestation_id', 'services_cat_prest_fk')
                    ->references('id')
                    ->on('categorie_prestations')
                    ->onDelete('cascade');
                $table->index('categorie_prestation_id');
            });
        }
        
        // Renommer dans la table prestations
        if (Schema::hasTable('prestations') && Schema::hasColumn('prestations', 'categories_bien_service_id')) {
            // Si categorie_prestation_id existe déjà, copier les données depuis categories_bien_service_id
            if (Schema::hasColumn('prestations', 'categorie_prestation_id')) {
                // Copier les données via la relation CategoryBienService
                DB::statement('
                    UPDATE prestations p
                    INNER JOIN categories_bien_services cbs ON p.categories_bien_service_id = cbs.id
                    SET p.categorie_prestation_id = cbs.categorie_prestation_id
                    WHERE p.categories_bien_service_id IS NOT NULL
                ');
            } else {
                // Ajouter la colonne categorie_prestation_id
                Schema::table('prestations', function (Blueprint $table) {
                    $table->unsignedBigInteger('categorie_prestation_id')->nullable()->after('categories_bien_service_id');
                });
                
                // Copier les données via la relation CategoryBienService
                DB::statement('
                    UPDATE prestations p
                    INNER JOIN categories_bien_services cbs ON p.categories_bien_service_id = cbs.id
                    SET p.categorie_prestation_id = cbs.categorie_prestation_id
                    WHERE p.categories_bien_service_id IS NOT NULL
                ');
            }
            
            // Supprimer l'ancienne clé étrangère
            try {
                DB::statement('ALTER TABLE prestations DROP FOREIGN KEY prestations_categories_bien_service_id_foreign');
            } catch (\Exception $e) {
                // Ignore si la clé n'existe pas
            }
            
            // Supprimer l'ancienne colonne
            Schema::table('prestations', function (Blueprint $table) {
                $table->dropColumn('categories_bien_service_id');
            });
            
            // Mettre à jour la clé étrangère de categorie_prestation_id si elle existe
            try {
                DB::statement('ALTER TABLE prestations DROP FOREIGN KEY prestations_categorie_prestation_id_foreign');
            } catch (\Exception $e) {
                // Ignore si la clé n'existe pas
            }
            
            // Ajouter la nouvelle clé étrangère
            Schema::table('prestations', function (Blueprint $table) {
                $table->foreign('categorie_prestation_id', 'prestations_cat_prest_fk')
                    ->references('id')
                    ->on('categorie_prestations')
                    ->onDelete('cascade');
                $table->index('categorie_prestation_id');
            });
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        // Restaurer dans la table articles
        if (Schema::hasTable('articles') && Schema::hasColumn('articles', 'categorie_prestation_id')) {
            Schema::table('articles', function (Blueprint $table) {
                $table->dropForeign('articles_cat_prest_fk');
                $table->dropIndex(['categorie_prestation_id']);
            });
            
            DB::statement('ALTER TABLE articles CHANGE categorie_prestation_id categories_bien_service_id BIGINT UNSIGNED NOT NULL');
            
            Schema::table('articles', function (Blueprint $table) {
                $table->foreign('categories_bien_service_id')
                    ->references('id')
                    ->on('categories_bien_services')
                    ->onDelete('cascade');
                $table->index('categories_bien_service_id');
            });
        }
        
        // Restaurer dans la table services
        if (Schema::hasTable('services') && Schema::hasColumn('services', 'categorie_prestation_id')) {
            Schema::table('services', function (Blueprint $table) {
                $table->dropForeign('services_cat_prest_fk');
                $table->dropIndex(['categorie_prestation_id']);
            });
            
            DB::statement('ALTER TABLE services CHANGE categorie_prestation_id categories_bien_service_id BIGINT UNSIGNED NOT NULL');
            
            Schema::table('services', function (Blueprint $table) {
                $table->foreign('categories_bien_service_id')
                    ->references('id')
                    ->on('categories_bien_services')
                    ->onDelete('cascade');
                $table->index('categories_bien_service_id');
            });
        }
        
        // Restaurer dans la table prestations
        if (Schema::hasTable('prestations') && Schema::hasColumn('prestations', 'categorie_prestation_id')) {
            Schema::table('prestations', function (Blueprint $table) {
                $table->dropForeign('prestations_cat_prest_fk');
                $table->dropIndex(['categorie_prestation_id']);
            });
            
            DB::statement('ALTER TABLE prestations CHANGE categorie_prestation_id categories_bien_service_id BIGINT UNSIGNED NULL');
            
            Schema::table('prestations', function (Blueprint $table) {
                $table->foreign('categories_bien_service_id')
                    ->references('id')
                    ->on('categories_bien_services')
                    ->onDelete('cascade');
                $table->index('categories_bien_service_id');
            });
        }
    }
};

