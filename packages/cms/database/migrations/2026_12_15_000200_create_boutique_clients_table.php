<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Module Boutique, comptes pros : la demande part à APPOLO Gestion (SIRET vérifié dans SIRENE), qui la valide ou la
 * refuse et prévient le site par webhook. `cle` est l'identifiant du compte côté gestion (stable d'un site à l'autre).
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('boutique_clients', function (Blueprint $table) {
            $table->id();
            $table->uuid('cle')->unique();
            $table->string('email', 190)->unique();
            $table->string('password')->nullable();
            $table->rememberToken();
            $table->string('societe', 190);
            $table->string('siret', 14);
            $table->string('prenom', 100)->nullable();
            $table->string('nom', 100)->nullable();
            $table->string('telephone', 40)->nullable();
            $table->string('activite', 190)->nullable();
            $table->text('message')->nullable();
            $table->string('statut', 20)->default('pending');
            $table->text('note')->nullable();
            $table->timestamp('decide_at')->nullable();
            $table->timestamp('verifie_at')->nullable();
            $table->timestamp('connecte_at')->nullable();
            $table->timestamps();
        });

        Schema::create('boutique_mots_de_passe', function (Blueprint $table) {
            $table->string('email', 190)->primary();
            $table->string('token');
            $table->timestamp('created_at')->nullable();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('boutique_mots_de_passe');
        Schema::dropIfExists('boutique_clients');
    }
};
