<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/** Contenus éditables du site : pages en blocs et leurs révisions, menus, médiathèque, redirections et réglages. */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('media_folders', function (Blueprint $table) {
            $table->id();
            $table->string('name')->unique();
            $table->timestamps();
        });

        Schema::create('media', function (Blueprint $table) {
            $table->id();
            $table->foreignId('folder_id')->nullable()->constrained('media_folders')->nullOnDelete();
            $table->uuid('uuid')->unique();
            $table->string('type'); // image, svg, video
            $table->string('name');
            $table->string('original_name');
            $table->string('mime');
            $table->unsignedBigInteger('size');
            $table->unsignedInteger('width')->nullable();
            $table->unsignedInteger('height')->nullable();
            $table->json('variants')->nullable(); // largeurs WebP générées, ex. [480, 960, 1600]
            $table->string('alt')->nullable();
            $table->string('credit')->nullable();
            $table->string('caption')->nullable();
            $table->unsignedTinyInteger('focal_x')->default(50);
            $table->unsignedTinyInteger('focal_y')->default(50);
            $table->timestamps();
        });

        Schema::create('pages', function (Blueprint $table) {
            $table->id();
            $table->foreignId('parent_id')->nullable()->constrained('pages')->restrictOnDelete();
            $table->string('title');
            $table->string('slug')->nullable(); // vide pour l'accueil
            $table->string('path')->unique();    // adresse complète, recalculée à chaque enregistrement
            $table->boolean('is_home')->default(false);
            $table->string('status')->default('brouillon'); // brouillon, publiee, programmee
            $table->dateTime('published_at')->nullable();
            $table->json('blocks')->nullable();
            $table->json('seo')->nullable();
            $table->foreignId('updated_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
        });

        Schema::create('page_revisions', function (Blueprint $table) {
            $table->id();
            $table->foreignId('page_id')->constrained()->cascadeOnDelete();
            $table->foreignId('user_id')->nullable()->constrained()->nullOnDelete();
            $table->json('data');
            $table->timestamp('created_at')->nullable();
        });

        Schema::create('menus', function (Blueprint $table) {
            $table->id();
            $table->string('location')->unique();
            $table->string('name');
            $table->json('items')->nullable();
            $table->timestamps();
        });

        Schema::create('redirects', function (Blueprint $table) {
            $table->id();
            $table->string('from_path')->unique();
            $table->string('to_path');
            $table->unsignedSmallInteger('status_code')->default(301);
            $table->unsignedInteger('hits')->default(0);
            $table->timestamp('last_hit_at')->nullable();
            $table->string('note')->nullable();
            $table->timestamps();
        });

        Schema::create('settings', function (Blueprint $table) {
            $table->string('key')->primary();
            $table->json('value')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        foreach (['settings', 'redirects', 'menus', 'page_revisions', 'pages', 'media', 'media_folders'] as $table) {
            Schema::dropIfExists($table);
        }
    }
};
