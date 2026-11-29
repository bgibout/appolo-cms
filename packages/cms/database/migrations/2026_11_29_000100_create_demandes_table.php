<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/** Demandes de démo et de devis envoyées depuis le site, et leur transmission à APPOLO Gestion. */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('demandes', function (Blueprint $table) {
            $table->id();
            $table->string('type', 10);
            $table->string('prenom', 80);
            $table->string('nom', 80);
            $table->string('email', 180);
            $table->string('telephone', 30)->nullable();
            $table->string('societe', 160);
            $table->string('fonction', 120)->nullable();
            $table->json('details')->nullable(); // champs propres au site (lot L4 : champs réglables du formulaire)
            $table->text('message')->nullable();
            $table->string('page_source', 255)->nullable();
            $table->string('origine', 255)->nullable();
            $table->string('bouton', 160)->nullable();
            $table->string('statut', 20)->default('nouvelle');
            $table->text('notes')->nullable();
            $table->string('gestion_status', 20)->nullable();
            $table->unsignedSmallInteger('gestion_attempts')->default(0);
            $table->text('gestion_error')->nullable();
            $table->unsignedBigInteger('gestion_opportunity_id')->nullable();
            $table->timestamp('gestion_sent_at')->nullable();
            $table->timestamps();
            $table->index(['gestion_status', 'gestion_attempts']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('demandes');
    }
};
