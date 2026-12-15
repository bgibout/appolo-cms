<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Module Boutique, commandes passées sur le site : panier payé par carte, ou borne avec abonnement. La commande,
 * le client et la facture vivent dans APPOLO Gestion ; le site garde le numéro, l'état du paiement et de quoi
 * confirmer au client. Commandes jamais payées effacées après 30 jours.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('boutique_commandes', function (Blueprint $table) {
            $table->id();
            $table->string('numero', 40)->unique();
            $table->string('type', 20)->default('panier');
            $table->foreignId('client_id')->nullable()->constrained('boutique_clients')->nullOnDelete();
            $table->string('email', 190);
            $table->string('nom', 190);
            $table->json('lignes');
            $table->decimal('montant_ttc', 12, 2)->nullable();
            $table->string('statut', 20)->default('a_payer');
            $table->string('reference', 40)->nullable();
            $table->timestamp('payee_at')->nullable();
            $table->timestamp('confirmee_at')->nullable();
            $table->timestamps();
            $table->index(['statut', 'created_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('boutique_commandes');
    }
};
