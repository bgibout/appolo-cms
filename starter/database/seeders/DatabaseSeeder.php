<?php

namespace Database\Seeders;

use Appolo\Cms\Database\Seeders\CmsSeeder;
use Illuminate\Database\Seeder;

/** Données de départ d'une installation (emplacements de menus). */
class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        $this->call(CmsSeeder::class);
    }
}
