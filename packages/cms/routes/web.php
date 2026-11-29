<?php

use Appolo\Cms\Http\Controllers\DemandeController;
use Appolo\Cms\Http\Controllers\GuideController;
use Appolo\Cms\Http\Controllers\PageController;
use Appolo\Cms\Http\Controllers\SitemapController;
use Illuminate\Support\Facades\Route;

// Aperçu d'une page depuis l'admin (lien signé valable une heure, partageable pour une validation).
Route::get('/apercu/{page}', [PageController::class, 'preview'])->middleware('signed')->name('pages.preview');

Route::get('/apercu-guide/{guide}', [GuideController::class, 'preview'])->middleware('signed')->name('guides.preview');

Route::get('/', [PageController::class, 'show'])->name('home');

// Rubrique Guides (admin › Guides).
Route::get('/guides', [GuideController::class, 'index'])->name('guides.index');
Route::get('/guides/{slug}', [GuideController::class, 'show'])->where('slug', '[a-z0-9-]+')->name('guides.show');

Route::get('/sitemap.xml', [SitemapController::class, 'sitemap'])->name('sitemap');
Route::get('/robots.txt', [SitemapController::class, 'robots']);

// Formulaires de démo et de devis (bloc « Formulaire », posé sur n'importe quelle page).
Route::post('/formulaires/{type}', [DemandeController::class, 'store'])->whereIn('type', ['demo', 'devis'])
    ->middleware('throttle:demandes')->name('demandes.store');

// Toutes les autres adresses : pages en blocs, puis redirections enregistrées (admin > Redirections), puis 404.
Route::fallback([PageController::class, 'show']);
