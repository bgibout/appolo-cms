<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/** Journal des imports de paquets de site : simulation, choix, opérations faites (pour l'annulation), résultat. */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('paquet_imports', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->nullable()->constrained()->nullOnDelete();
            $table->string('fichier_nom');
            $table->string('chemin');
            $table->string('mode', 20);
            $table->json('choix')->nullable();
            $table->json('simulation')->nullable();
            $table->json('operations')->nullable();
            $table->json('resultat')->nullable();
            $table->string('statut', 20)->default('simule');
            $table->text('erreur')->nullable();
            $table->timestamp('applique_le')->nullable();
            $table->timestamp('annule_le')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('paquet_imports');
    }
};
