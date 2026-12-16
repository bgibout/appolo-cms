<?php

use Appolo\Cms\Http\Controllers\BoutiqueController;
use Appolo\Cms\Http\Controllers\DemandeController;
use Appolo\Cms\Http\Controllers\DiagnosticController;
use Appolo\Cms\Http\Controllers\EspaceProController;
use Appolo\Cms\Http\Controllers\GuideController;
use Appolo\Cms\Http\Controllers\PageController;
use Appolo\Cms\Http\Controllers\PanierController;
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
// Panier, commande et paiement (avant les catégories : ces adresses ne sont pas des catégories).
Route::controller(PanierController::class)->prefix('boutique')->name('boutique.')->group(function () {
    Route::get('/panier', 'panier')->name('panier');
    Route::post('/panier', 'changer')->name('panier.changer');
    Route::post('/panier/ajouter', 'ajouter')->name('panier.ajouter');
    Route::get('/commande', 'commande')->name('commande');
    Route::post('/commande', 'commander')->middleware('throttle:boutique-paiement')->name('commander');
    Route::get('/commande/{numero}', 'suivi')->where('numero', 'W[0-9]{6}-[A-Z0-9]{8}')->name('suivi');
    Route::get('/abonnement/{produit}', 'abonnement')->where('produit', '[a-z0-9-]+')->name('abonnement');
    Route::post('/abonnement/{produit}', 'souscrire')->where('produit', '[a-z0-9-]+')->middleware('throttle:boutique-paiement')->name('souscrire');
});
Route::get('/boutique/{categorie}', [BoutiqueController::class, 'categorie'])->where('categorie', '[a-z0-9-]+')->name('boutique.categorie');
Route::get('/boutique/{categorie}/{produit}', [BoutiqueController::class, 'produit'])->where(['categorie' => '[a-z0-9-]+', 'produit' => '[a-z0-9-]+'])->name('boutique.produit');

// Espace pro de la boutique : comptes validés par APPOLO Gestion, commandes et factures (pages non indexées).
Route::get('/espace-pro', [EspaceProController::class, 'compte'])->name('espace-pro');
Route::controller(EspaceProController::class)->prefix('espace-pro')->name('espace-pro.')->group(function () {
    Route::get('/connexion', 'connexion')->name('connexion');
    Route::post('/connexion', 'connecter')->middleware('throttle:boutique-connexion')->name('connecter');
    Route::post('/deconnexion', 'deconnecter')->name('deconnexion');
    Route::get('/demande', 'demande')->name('demande');
    Route::post('/demande', 'demander')->middleware('throttle:boutique-demande')->name('demander');
    Route::get('/siret/{siret}', 'siret')->where('siret', '[0-9 ]{14,17}')->middleware('throttle:boutique-siret')->name('siret');
    Route::post('/mot-de-passe-actuel', 'changerMotDePasse')->name('changer');
    Route::get('/mot-de-passe', 'oubli')->name('mot-de-passe');
    Route::post('/mot-de-passe', 'envoyerLien')->middleware('throttle:boutique-demande')->name('envoyer-lien');
    Route::get('/mot-de-passe/{jeton}', 'nouveau')->name('mot-de-passe.nouveau');
    Route::post('/nouveau-mot-de-passe', 'enregistrer')->middleware('throttle:boutique-connexion')->name('enregistrer');
    Route::post('/recommander/{reference}', 'recommander')->where('reference', '[A-Za-z0-9-]{1,40}')->name('recommander');
    Route::get('/factures/{reference}', 'facture')->where('reference', '[A-Za-z0-9-]{1,40}')->name('facture');
});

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
