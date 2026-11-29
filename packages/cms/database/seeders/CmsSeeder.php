<?php

namespace Appolo\Cms\Database\Seeders;

use Appolo\Cms\Models\Menu;
use Illuminate\Database\Seeder;

/** Données de départ d'une installation : les emplacements de menus, vides. Sans effet sur une installation existante. */
class CmsSeeder extends Seeder
{
    public function run(): void
    {
        foreach (Menu::LOCATIONS as $location => $name) {
            Menu::firstOrCreate(['location' => $location], ['name' => $name, 'items' => []]);
        }
    }
}
