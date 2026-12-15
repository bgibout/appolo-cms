<?php

namespace Appolo\Cms\Http\Controllers;

use Appolo\Cms\Boutique\ComptesGestion;
use Appolo\Cms\Boutique\Confirmation;
use Appolo\Cms\Boutique\Invitation;
use Appolo\Cms\Mail\Boutique\CompteDecide;
use Appolo\Cms\Models\ClientBoutique;
use Appolo\Cms\Models\Commande;
use Appolo\Cms\Models\Produit;
use Appolo\Cms\Support\Integrations;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Mail;

/**
 * Événements de la gestion (docs/API-SAAS.md, « Webhooks ») : signature HMAC de « horodatage.corps » vérifiée sur le
 * corps brut, 5 minutes de tolérance, un même événement traité une seule fois. account.accepted / account.refused
 * ouvrent ou ferment le compte pro et préviennent le client ; order.created confirme une commande payée (panier ou
 * borne) ; les autres événements sont acceptés sans suite.
 */
class BoutiqueWebhookController
{
    public function __invoke(Request $request): JsonResponse
    {
        abort_unless(Produit::active(), 404);
        $secret = Integrations::boutiqueWebhookSecret();
        $horodatage = (string) $request->header('X-Appolo-Timestamp');
        $signature = (string) $request->header('X-Appolo-Signature');
        $attendue = 'sha256='.hash_hmac('sha256', $horodatage.'.'.$request->getContent(), (string) $secret);
        abort_unless($secret && ctype_digit($horodatage) && abs(time() - (int) $horodatage) <= 300 && hash_equals($attendue, $signature), 401);

        $evenement = (string) $request->json('event');
        $id = (string) $request->json('id');
        if ($id === '' || ! Cache::add('boutique.webhook.'.$id, true, now()->addDays(2))) {
            return response()->json(['ok' => true, 'deja' => true]);
        }

        if (in_array($evenement, ['account.accepted', 'account.refused'], true)) {
            $compte = (array) $request->json('account');
            $client = ClientBoutique::query()->where('cle', (string) ($compte['id'] ?? ''))->first();
            if ($client && ComptesGestion::appliquer($client, $compte)) {
                $client->estPro() ? Invitation::envoyer($client) : Mail::to($client->email)->send(new CompteDecide($client));
            }
        }

        if ($evenement === 'order.created') {
            $etat = (array) $request->json('order');
            $commande = Commande::query()->where('numero', (string) ($etat['id'] ?? ''))->first();
            if ($commande) {
                Confirmation::appliquer($commande, $etat);
            }
        }

        return response()->json(['ok' => true]);
    }
}
