<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/** Catégorie réservée aux pros (présentoirs…) : absente de la boutique publique, montrée dans l'espace pro. */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('boutique_categories', function (Blueprint $table) {
            $table->boolean('pros')->default(false)->after('active');
        });
    }

    public function down(): void
    {
        Schema::table('boutique_categories', function (Blueprint $table) {
            $table->dropColumn('pros');
        });
    }
};
