<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/** Réalisations de la rubrique /realisations (portfolio) : fiche projet en blocs, avec client, services, équipe et outils. */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('realisations', function (Blueprint $table) {
            $table->id();
            $table->string('title', 160);
            $table->string('slug', 120)->unique();
            $table->string('client', 160)->nullable();
            $table->unsignedSmallInteger('annee')->nullable();
            $table->json('services')->nullable();
            $table->text('chapo')->nullable();
            $table->unsignedBigInteger('cover_media')->nullable();
            $table->string('lien')->nullable();
            $table->json('equipe')->nullable();
            $table->json('outils')->nullable();
            $table->json('blocks')->nullable();
            $table->boolean('en_avant')->default(false);
            $table->string('status', 20)->default('brouillon');
            $table->timestamp('published_at')->nullable();
            $table->json('seo')->nullable();
            $table->timestamps();
            $table->index(['status', 'published_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('realisations');
    }
};
