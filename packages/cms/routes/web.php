<?php

use Appolo\Cms\Http\Controllers\BoutiqueController;
use Appolo\Cms\Http\Controllers\DemandeController;
use Appolo\Cms\Http\Controllers\DiagnosticController;
use Appolo\Cms\Http\Controllers\GuideController;
use Appolo\Cms\Http\Controllers\PageController;
use Appolo\Cms\Http\Controllers\RealisationController;
use Appolo\Cms\Http\Controllers\SanteController;
use Appolo\Cms\Http\Controllers\SitemapController;
use Appolo\Cms\Models\Demande;
use Illuminate\Support\Facades\Route;

// Aperçu d'une page depuis l'admin (lien signé valable une heure, partageable pour une validation).
Route::get('/apercu/{page}', [PageController::class, 'preview'])->middleware('signed')->name('pages.preview');

Route::get('/apercu-guide/{guide}', [GuideController::class, 'preview'])->middleware('signed')->name('guides.preview');
Route::get('/apercu-realisation/{realisation}', [RealisationController::class, 'preview'])->middleware('signed')->name('realisations.preview');
Route::get('/apercu-produit/{produit}', [BoutiqueController::class, 'preview'])->middleware('signed')->name('boutique.preview');

Route::get('/', [PageController::class, 'show'])->name('home');

// Rubrique Guides (admin › Guides).
Route::get('/guides', [GuideController::class, 'index'])->name('guides.index');
Route::get('/guides/{slug}', [GuideController::class, 'show'])->where('slug', '[a-z0-9-]+')->name('guides.show');

// Rubrique Réalisations (portfolio), si elle est activée dans les réglages.
Route::get('/realisations', [RealisationController::class, 'index'])->name('realisations.index');
Route::get('/realisations/{slug}', [RealisationController::class, 'show'])->where('slug', '[a-z0-9-]+')->name('realisations.show');

// Rubrique Boutique, si le module est activé : catégories et fiches produits, prix et stock lus dans APPOLO Gestion.
Route::get('/boutique', [BoutiqueController::class, 'index'])->name('boutique.index');
Route::get('/boutique/{categorie}', [BoutiqueController::class, 'categorie'])->where('categorie', '[a-z0-9-]+')->name('boutique.categorie');
Route::get('/boutique/{categorie}/{produit}', [BoutiqueController::class, 'produit'])->where(['categorie' => '[a-z0-9-]+', 'produit' => '[a-z0-9-]+'])->name('boutique.produit');

// Santé de l'installation (agent de mise à jour, console) : version servie et base joignable.
Route::get('/_cms/sante', SanteController::class)->name('cms.sante');

Route::get('/sitemap.xml', [SitemapController::class, 'sitemap'])->name('sitemap');
Route::get('/robots.txt', [SitemapController::class, 'robots']);
// Adresse demandée d'office par les navigateurs et les moteurs : renvoie vers l'icône du site (Configuration › Identité).
Route::get('/favicon.ico', [SitemapController::class, 'favicon']);

// Formulaires de démo, de devis et de contact (bloc « Formulaire », posé sur n'importe quelle page).
Route::post('/formulaires/{type}', [DemandeController::class, 'store'])->whereIn('type', array_keys(Demande::FORMULAIRES))
    ->middleware('throttle:demandes')->name('demandes.store');

// Diagnostic offert (bloc « Diagnostic ») : lancement, puis page de résultat (lien privé, non indexé, gardé douze mois).
Route::post('/diagnostic-offert', [DiagnosticController::class, 'store'])->middleware('throttle:diagnostics')->name('diagnostics.store');
Route::get('/diagnostic/resultat/{uuid}', [DiagnosticController::class, 'show'])->whereUuid('uuid')->name('diagnostics.show');

// Toutes les autres adresses : pages en blocs, puis redirections enregistrées (admin > Redirections), puis 404.
Route::fallback([PageController::class, 'show']);
