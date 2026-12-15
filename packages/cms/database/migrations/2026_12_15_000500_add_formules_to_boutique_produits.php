<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Fiche produit : marque, conditionnement (nombre d'unités par lot vendu, pour le prix à l'unité) et formules
 * (plusieurs articles de la gestion présentés côte à côte sur la même fiche, par exemple achat ou abonnement).
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('boutique_produits', function (Blueprint $table) {
            $table->string('marque', 120)->nullable();
            $table->unsignedInteger('conditionnement')->nullable();
            $table->string('unite', 60)->nullable();
            $table->json('formules')->nullable();
        });
    }

    public function down(): void
    {
        Schema::table('boutique_produits', function (Blueprint $table) {
            $table->dropColumn(['marque', 'conditionnement', 'unite', 'formules']);
        });
    }
};
