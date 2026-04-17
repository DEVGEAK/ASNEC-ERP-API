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
        Schema::table('email_configurations', function (Blueprint $table) {
            // Largeur de la page
            $table->enum('page_width_type', ['centered', 'full_width', 'custom'])->default('centered')->after('is_active')->comment('Type de largeur: centré, pleine largeur, ou personnalisé');
            $table->integer('page_width')->nullable()->after('page_width_type')->comment('Largeur personnalisée en pixels (si type = custom)');
            
            // Taille du header
            $table->integer('header_height')->nullable()->after('header_text_color')->comment('Hauteur du header en pixels');
            $table->integer('header_padding_top')->default(30)->after('header_height')->comment('Padding top du header en pixels');
            $table->integer('header_padding_bottom')->default(30)->after('header_padding_top')->comment('Padding bottom du header en pixels');
            $table->integer('header_padding_left')->default(30)->after('header_padding_bottom')->comment('Padding left du header en pixels');
            $table->integer('header_padding_right')->default(30)->after('header_padding_left')->comment('Padding right du header en pixels');
            
            // Taille du footer
            $table->integer('footer_height')->nullable()->after('footer_text_color')->comment('Hauteur du footer en pixels');
            $table->integer('footer_padding_top')->default(30)->after('footer_height')->comment('Padding top du footer en pixels');
            $table->integer('footer_padding_bottom')->default(30)->after('footer_padding_top')->comment('Padding bottom du footer en pixels');
            $table->integer('footer_padding_left')->default(30)->after('footer_padding_bottom')->comment('Padding left du footer en pixels');
            $table->integer('footer_padding_right')->default(30)->after('footer_padding_left')->comment('Padding right du footer en pixels');
            
            // Alignement du contenu
            $table->enum('content_text_align', ['left', 'center', 'right', 'justify'])->default('left')->after('page_width')->comment('Alignement du texte du contenu');
            $table->integer('content_padding_top')->default(30)->after('content_text_align')->comment('Padding top du contenu en pixels');
            $table->integer('content_padding_bottom')->default(30)->after('content_padding_top')->comment('Padding bottom du contenu en pixels');
            $table->integer('content_padding_left')->default(30)->after('content_padding_bottom')->comment('Padding left du contenu en pixels');
            $table->integer('content_padding_right')->default(30)->after('content_padding_left')->comment('Padding right du contenu en pixels');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('email_configurations', function (Blueprint $table) {
            $table->dropColumn([
                'page_width_type',
                'page_width',
                'header_height',
                'header_padding_top',
                'header_padding_bottom',
                'header_padding_left',
                'header_padding_right',
                'footer_height',
                'footer_padding_top',
                'footer_padding_bottom',
                'footer_padding_left',
                'footer_padding_right',
                'content_text_align',
                'content_padding_top',
                'content_padding_bottom',
                'content_padding_left',
                'content_padding_right',
            ]);
        });
    }
};