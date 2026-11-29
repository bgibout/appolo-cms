<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/** Envoi des demandes à l'application reliée au site (destination « appli », pour portail.pro). */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('demandes', function (Blueprint $table) {
            $table->string('appli_status', 20)->nullable();
            $table->unsignedSmallInteger('appli_attempts')->default(0);
            $table->text('appli_error')->nullable();
            $table->string('appli_reference', 80)->nullable();
            $table->timestamp('appli_sent_at')->nullable();
        });
    }

    public function down(): void
    {
        Schema::table('demandes', function (Blueprint $table) {
            $table->dropColumn(['appli_status', 'appli_attempts', 'appli_error', 'appli_reference', 'appli_sent_at']);
        });
    }
};
