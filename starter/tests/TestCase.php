<?php

namespace Tests;

use Appolo\Cms\Models\Setting;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Foundation\Testing\TestCase as BaseTestCase;

abstract class TestCase extends BaseTestCase
{
    /** Réglages d'un site d'essai, posés avant chaque test qui a une base. */
    public const REGLAGES = [
        'nom_site' => 'Exemple',
        'guides_categories' => [['cle' => 'organiser', 'libelle' => 'Organiser'], ['cle' => 'regles', 'libelle' => 'Règles'], ['cle' => 'idees', 'libelle' => 'Idées']],
        'logiciel_description' => 'Logiciel d\'essai.',
        'offre_prix' => '79',
        'offre_description' => 'Prix mensuel hors taxes.',
    ];

    protected function setUp(): void
    {
        parent::setUp();

        if (in_array(RefreshDatabase::class, class_uses_recursive($this), true)) {
            Setting::put(self::REGLAGES);
        }
    }
}
