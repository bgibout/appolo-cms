<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Fiche produit : options proposées avec chaque formule (articles de la gestion pris en plus, une fois : pied pliant et sac
 * de transport à la place du support mural de la borne…).
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('boutique_produits', function (Blueprint $table) {
            $table->json('options')->nullable();
        });
    }

    public function down(): void
    {
        Schema::table('boutique_produits', function (Blueprint $table) {
            $table->dropColumn('options');
        });
    }
};
