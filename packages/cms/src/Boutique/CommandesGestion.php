<?php

namespace Appolo\Cms\Boutique;

use Appolo\Cms\Models\ClientBoutique;
use Appolo\Cms\Models\Commande;
use Appolo\Cms\Support\Integrations;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Client\PendingRequest;
use Illuminate\Http\Client\Response;
use Illuminate\Support\Facades\Http;
use Illuminate\Validation\ValidationException;

/**
 * Commandes auprès d'APPOLO Gestion (docs/API-BOUTIQUE.md de la gestion) : prix du panier, page de paiement Stripe
 * d'un panier ou d'une borne avec abonnement, état du paiement. La gestion calcule prix, port et totaux.
 */
class CommandesGestion
{
    /**
     * Prix du panier : prix pro HT pour un compte pro validé, sinon prix public.
     *
     * @return array<string, mixed> quote de la gestion
     *
     * @throws ValidationException article plus en vente, quantité au-delà du stock, port impossible
     * @throws GestionIndisponible
     */
    public static function devis(array $articles, ?ClientBoutique $client, bool $entreprise = false): array
    {
        $pro = (bool) $client?->estPro();
        $reponse = self::requete(fn (PendingRequest $http) => $http->post('quote', array_filter([
            'account_id' => $pro ? $client->cle : null,
            'business' => ! $pro && $entreprise ? true : null,
            'items' => $articles,
        ])));
        self::refus($reponse);

        return (array) $reponse->json('quote');
    }

    /**
     * Page de paiement Stripe d'un panier.
     *
     * @return array{url: string, amount_ttc: ?string}
     */
    public static function payer(Commande $commande, array $donnees): array
    {
        $reponse = self::requete(fn (PendingRequest $http) => $http->post('orders/'.$commande->numero.'/checkout', $donnees));
        self::refus($reponse);

        return (array) $reponse->json('checkout');
    }

    /**
     * Page de paiement Stripe d'un article avec abonnement (frais d'entrée, port et première mensualité).
     *
     * @return array{url: string, amount_ttc: ?string}
     */
    public static function souscrire(Commande $commande, array $donnees): array
    {
        $reponse = self::requete(fn (PendingRequest $http) => $http->post('subscriptions/'.$commande->numero.'/checkout', $donnees));
        self::refus($reponse);

        return (array) $reponse->json('checkout');
    }

    /** @return array<string, mixed>|null état du paiement dans la gestion (status, amount_ttc, order) */
    public static function etat(Commande $commande): ?array
    {
        $chemin = $commande->type === Commande::ABONNEMENT ? 'subscriptions/' : 'orders/';
        $reponse = self::requete(fn (PendingRequest $http) => $http->get($chemin.$commande->numero));
        if ($reponse->status() === 404) {
            return null;
        }
        if (! $reponse->successful()) {
            throw new GestionIndisponible('Réponse '.$reponse->status().' de la gestion.');
        }

        return (array) $reponse->json($commande->type === Commande::ABONNEMENT ? 'subscription' : 'order');
    }

    /** Identifiant d'un client sans compte dans la gestion : le même e-mail (et SIRET) retrouve la même fiche. */
    public static function identifiantVisiteur(string $email, ?string $siret): string
    {
        return 'web-'.substr(hash('sha256', mb_strtolower(trim($email)).'|'.$siret), 0, 32);
    }

    private static function refus(Response $reponse): void
    {
        if ($reponse->status() === 422) {
            $messages = collect((array) $reponse->json('errors'))->flatten()->filter()->unique()->values()->all();
            throw ValidationException::withMessages(['gestion' => $messages ?: [(string) $reponse->json('message', 'Commande refusée.')]]);
        }
        if (in_array($reponse->status(), [502, 503], true)) {
            throw new GestionIndisponible('Paiement indisponible : '.$reponse->json('error'));
        }
        if (! $reponse->successful()) {
            throw new GestionIndisponible('Réponse '.$reponse->status().' de la gestion.');
        }
    }

    /** @param  callable(PendingRequest): Response  $appel */
    private static function requete(callable $appel): Response
    {
        if (! CatalogueGestion::configure()) {
            throw new GestionIndisponible('Liaison avec la gestion non réglée.');
        }
        try {
            return $appel(Http::withToken((string) Integrations::boutiqueJeton())->acceptJson()->timeout(20)
                ->baseUrl(Integrations::boutiqueUrl().'/api/v1/boutique/'));
        } catch (ConnectionException $e) {
            throw new GestionIndisponible('Gestion injoignable : '.$e->getMessage(), previous: $e);
        }
    }
}
