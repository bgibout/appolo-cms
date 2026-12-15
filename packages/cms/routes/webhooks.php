<?php

use Appolo\Cms\Http\Controllers\BoutiqueWebhookController;
use Illuminate\Support\Facades\Route;

// Webhooks d'APPOLO Gestion pour la boutique (décision sur un compte pro), signés par le secret de l'application.
Route::post('/_cms/boutique/webhook', BoutiqueWebhookController::class)->name('boutique.webhook');
