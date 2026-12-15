<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Reprise de l'ancienne boutique (PrestaShop) : comptes pros repris (date et n° d'origine) et invitations à choisir
 * un mot de passe, valables deux semaines (à part des liens « mot de passe oublié », valables une heure).
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('boutique_clients', function (Blueprint $table) {
            $table->timestamp('repris_at')->nullable();
            $table->string('reprise_id', 40)->nullable()->index();
            $table->timestamp('invite_at')->nullable();
        });

        Schema::create('boutique_invitations', function (Blueprint $table) {
            $table->string('email', 190)->primary();
            $table->string('token');
            $table->timestamp('created_at')->nullable();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('boutique_invitations');
        Schema::table('boutique_clients', function (Blueprint $table) {
            $table->dropColumn(['repris_at', 'reprise_id', 'invite_at']);
        });
    }
};
