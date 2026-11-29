<?php

use Appolo\Cms\Models\Guide;
use Appolo\Cms\Models\Page;
use Appolo\Cms\Models\Realisation;
use Appolo\Cms\Models\Setting;
use Illuminate\Database\Migrations\Migration;

/**
 * Le diagnostic offert devient un module à activer (Configuration › Modules). Un site qui emploie déjà le bloc le
 * garde actif ; les autres le trouvent désactivé.
 */
return new class extends Migration
{
    public function up(): void
    {
        if (Setting::query()->where('key', 'diagnostic_actif')->exists()) {
            return;
        }
        $emploie = fn ($modele) => $modele::query()->get(['id', 'blocks'])
            ->contains(fn ($m) => collect((array) $m->blocks)->contains('type', 'diagnostic'));
        if ($emploie(Page::class) || $emploie(Guide::class) || $emploie(Realisation::class)) {
            Setting::put(['diagnostic_actif' => true]);
        }
    }

    public function down(): void {}
};
