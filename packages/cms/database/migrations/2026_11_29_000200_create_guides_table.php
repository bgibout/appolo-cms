<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/** Guides de la rubrique /guides : rédigés en blocs comme les pages, avec catégorie, FAQ et publication programmée. */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('guides', function (Blueprint $table) {
            $table->id();
            $table->string('title', 160);
            $table->string('slug', 120)->unique();
            $table->string('categorie', 30);
            $table->text('chapo')->nullable();
            $table->unsignedBigInteger('cover_media')->nullable();
            $table->string('author', 120)->nullable();
            $table->json('blocks')->nullable();
            $table->json('faq')->nullable();
            $table->string('status', 20)->default('brouillon');
            $table->timestamp('published_at')->nullable();
            $table->json('seo')->nullable();
            $table->timestamps();
            $table->index(['status', 'published_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('guides');
    }
};
