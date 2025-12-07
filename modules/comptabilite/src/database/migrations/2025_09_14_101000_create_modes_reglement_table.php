<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        if (!Schema::hasTable('modes_reglement')) {
            Schema::create('modes_reglement', function (Blueprint $table) {
                $table->id();
                $table->string('code')->unique();
                $table->string('name');
                $table->string('type');
                $table->integer('delai_encaissement')->default(0);
                $table->decimal('frais_fixe', 10, 2)->default(0);
                $table->decimal('frais_commission', 5, 4)->default(0);
                $table->enum('status', ['actif', 'inactif'])->default('actif');
                
                // Journal comptable associé (pour les écritures comptables de paiement)
                // La clé étrangère sera ajoutée après la création de journaux_comptables
                $table->unsignedBigInteger('journal_id')->nullable()->comment('Journal comptable associé pour les écritures de paiement');
                
                $table->unsignedBigInteger('created_by')->nullable();
                $table->unsignedBigInteger('updated_by')->nullable();
                $table->unsignedBigInteger('deleted_by')->nullable();
                $table->timestamps();
                $table->softDeletes();

                $table->foreign('created_by')->references('id')->on('users')->onDelete('set null');
                $table->foreign('updated_by')->references('id')->on('users')->onDelete('set null');
                $table->foreign('deleted_by')->references('id')->on('users')->onDelete('set null');
                
                // Index pour journal_id
                $table->index('journal_id');
            });

            // Ajouter la clé étrangère vers journaux_comptables si la table existe
            if (Schema::hasTable('journaux_comptables')) {
                Schema::table('modes_reglement', function (Blueprint $table) {
                    $table->foreign('journal_id')->references('id')->on('journaux_comptables')->onDelete('set null');
                });
            }
        } else {
            // Si la table existe déjà, ajouter la colonne journal_id si elle n'existe pas
            if (!Schema::hasColumn('modes_reglement', 'journal_id')) {
                Schema::table('modes_reglement', function (Blueprint $table) {
                    $table->unsignedBigInteger('journal_id')->nullable()->after('status')->comment('Journal comptable associé pour les écritures de paiement');
                    $table->index('journal_id');
                    
                    // Ajouter la clé étrangère si journaux_comptables existe
                    if (Schema::hasTable('journaux_comptables')) {
                        $table->foreign('journal_id')->references('id')->on('journaux_comptables')->onDelete('set null');
                    }
                });
            } else {
                // Si la colonne existe mais pas la clé étrangère
                if (Schema::hasTable('journaux_comptables')) {
                    Schema::table('modes_reglement', function (Blueprint $table) {
                        // Vérifier si la clé étrangère n'existe pas déjà
                        $foreignKeys = DB::select("
                            SELECT CONSTRAINT_NAME 
                            FROM information_schema.KEY_COLUMN_USAGE 
                            WHERE TABLE_SCHEMA = DATABASE() 
                            AND TABLE_NAME = 'modes_reglement' 
                            AND COLUMN_NAME = 'journal_id' 
                            AND REFERENCED_TABLE_NAME IS NOT NULL
                        ");
                        
                        if (empty($foreignKeys)) {
                            $table->foreign('journal_id')->references('id')->on('journaux_comptables')->onDelete('set null');
                        }
                    });
                }
            }
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('modes_reglement');
    }
};

