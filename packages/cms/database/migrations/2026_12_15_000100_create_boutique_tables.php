<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Module Boutique : catégories et fiches produits rédigées dans le CMS. Une fiche renvoie à un article d'APPOLO Gestion
 * par son code (sku) ; prix, stock et offres viennent toujours de la gestion, jamais d'ici.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('boutique_categories', function (Blueprint $table) {
            $table->id();
            $table->string('title', 120);
            $table->string('slug', 80)->unique();
            $table->text('chapo')->nullable();
            $table->unsignedBigInteger('cover_media')->nullable();
            $table->unsignedInteger('ordre')->default(0);
            $table->boolean('active')->default(true);
            $table->json('seo')->nullable();
            $table->timestamps();
        });

        Schema::create('boutique_produits', function (Blueprint $table) {
            $table->id();
            $table->string('sku', 60)->unique();
            $table->string('title', 160);
            $table->string('slug', 120)->unique();
            $table->foreignId('categorie_id')->nullable()->constrained('boutique_categories')->nullOnDelete();
            $table->text('chapo')->nullable();
            $table->json('photos')->nullable();
            $table->json('caracteristiques')->nullable();
            $table->json('blocks')->nullable();
            $table->boolean('en_avant')->default(false);
            $table->unsignedInteger('ordre')->default(0);
            $table->string('status', 20)->default('brouillon');
            $table->timestamp('published_at')->nullable();
            $table->json('seo')->nullable();
            $table->timestamps();
            $table->index(['status', 'published_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('boutique_produits');
        Schema::dropIfExists('boutique_categories');
    }
};
