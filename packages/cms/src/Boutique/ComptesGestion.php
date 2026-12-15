<?php

namespace Appolo\Cms\Boutique;

use Appolo\Cms\Models\ClientBoutique;
use Appolo\Cms\Support\Integrations;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Client\PendingRequest;
use Illuminate\Http\Client\Response;
use Illuminate\Support\Facades\Http;
use Illuminate\Validation\ValidationException;

/**
 * Comptes pros auprès d'APPOLO Gestion (docs/API-BOUTIQUE.md de la gestion) : SIRET dans SIRENE, demande de compte,
 * état de la décision, commandes et factures du client. La gestion fait foi ; le site garde une copie de l'état.
 */
class ComptesGestion
{
    /** Correspondance des champs de la gestion vers ceux du formulaire du site, pour les erreurs 422. */
    private const CHAMPS = ['name' => 'societe', 'siret' => 'siret', 'email' => 'email', 'first_name' => 'prenom', 'last_name' => 'nom', 'phone' => 'telephone', 'activity' => 'activite', 'message' => 'message'];

    /** @return array<string, mixed>|null établissement trouvé dans SIRENE, null s'il est introuvable */
    public static function siret(string $siret): ?array
    {
        $reponse = self::requete(fn (PendingRequest $http) => $http->get('siret/'.$siret));
        if ($reponse->status() === 404) {
            return null;
        }
        self::controler($reponse);

        return (array) $reponse->json('establishment');
    }

    /**
     * Envoie la demande de compte (ou la met à jour tant qu'elle n'est pas décidée).
     *
     * @throws ValidationException erreurs de la gestion, rangées sous les champs du formulaire
     * @throws GestionIndisponible
     */
    public static function demander(ClientBoutique $client): array
    {
        $reponse = self::requete(fn (PendingRequest $http) => $http->put('accounts/'.$client->cle, array_filter([
            'email' => $client->email, 'name' => $client->societe, 'siret' => $client->siret,
            'first_name' => $client->prenom, 'last_name' => $client->nom, 'phone' => $client->telephone,
            'activity' => $client->activite, 'message' => $client->message,
        ], fn ($v) => filled($v))));
        if ($reponse->status() === 422) {
            $erreurs = [];
            foreach ((array) $reponse->json('errors') as $champ => $messages) {
                $erreurs[self::CHAMPS[$champ] ?? 'siret'] = (array) $messages;
            }
            throw ValidationException::withMessages($erreurs ?: ['siret' => [(string) $reponse->json('message', 'Demande refusée par la gestion.')]]);
        }
        self::controler($reponse);

        return (array) $reponse->json('account');
    }

    /** Relit l'état du compte dans la gestion et le recopie ; sans réponse, l'état gardé reste. */
    public static function relire(ClientBoutique $client): ClientBoutique
    {
        try {
            $reponse = self::requete(fn (PendingRequest $http) => $http->get('accounts/'.$client->cle));
            self::controler($reponse);
            self::appliquer($client, (array) $reponse->json('account'));
        } catch (GestionIndisponible $e) {
            report($e);
        }
        $client->forceFill(['verifie_at' => now()])->save();

        return $client;
    }

    /**
     * Recopie l'état venu de la gestion (réponse ou webhook).
     *
     * @return bool vrai si le compte vient d'être décidé (validé ou refusé)
     */
    public static function appliquer(ClientBoutique $client, array $compte): bool
    {
        $statut = (string) ($compte['status'] ?? '');
        if (! array_key_exists($statut, ClientBoutique::STATUTS) || $statut === $client->statut) {
            return false;
        }
        $client->forceFill(['statut' => $statut, 'note' => $compte['note'] ?? null, 'decide_at' => $statut === ClientBoutique::PENDING ? null : now()])->save();

        return $statut !== ClientBoutique::PENDING;
    }

    /** @return list<array<string, mixed>> commandes de la boutique du client, les plus récentes d'abord */
    public static function commandes(ClientBoutique $client): array
    {
        $reponse = self::requete(fn (PendingRequest $http) => $http->get('accounts/'.$client->cle.'/orders'));
        self::controler($reponse);

        return array_values(array_filter((array) $reponse->json('orders'), 'is_array'));
    }

    /** PDF de la facture d'une commande de la boutique. */
    public static function facture(string $reference): ?string
    {
        $reponse = self::requete(fn (PendingRequest $http) => $http->accept('application/pdf')->get('orders/'.rawurlencode($reference).'/invoice.pdf'));
        if ($reponse->status() === 404) {
            return null;
        }
        self::controler($reponse);

        return $reponse->body();
    }

    /** @param  callable(PendingRequest): Response  $appel */
    private static function requete(callable $appel): Response
    {
        if (! CatalogueGestion::configure()) {
            throw new GestionIndisponible('Liaison avec la gestion non réglée.');
        }
        try {
            return $appel(Http::withToken((string) Integrations::boutiqueJeton())->acceptJson()->timeout(10)
                ->baseUrl(Integrations::boutiqueUrl().'/api/v1/boutique/'));
        } catch (ConnectionException $e) {
            throw new GestionIndisponible('Gestion injoignable : '.$e->getMessage(), previous: $e);
        }
    }

    private static function controler(Response $reponse): void
    {
        if (! $reponse->successful()) {
            throw new GestionIndisponible('Réponse '.$reponse->status().' de la gestion.');
        }
    }
}
