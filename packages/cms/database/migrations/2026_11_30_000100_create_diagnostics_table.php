<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/** Diagnostics de site demandés par les visiteurs (bloc « Diagnostic offert »), gardés douze mois. */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('diagnostics', function (Blueprint $table) {
            $table->id();
            $table->uuid('uuid')->unique();
            $table->string('url', 500);
            $table->string('url_finale', 500)->nullable();
            $table->string('statut', 12)->default('en-cours');
            $table->unsignedTinyInteger('score')->nullable();
            $table->json('resultats')->nullable();
            $table->string('erreur', 500)->nullable();
            $table->string('prenom', 80);
            $table->string('nom', 80);
            $table->string('email', 180);
            $table->string('telephone', 30)->nullable();
            $table->string('societe', 160)->nullable();
            $table->string('page_source', 255)->nullable();
            $table->foreignId('demande_id')->nullable()->constrained('demandes')->nullOnDelete();
            $table->timestamp('termine_le')->nullable();
            $table->timestamps();
            $table->index('created_at');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('diagnostics');
    }
};
