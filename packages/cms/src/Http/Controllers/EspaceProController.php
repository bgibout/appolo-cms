<?php

namespace Appolo\Cms\Http\Controllers;

use Appolo\Cms\Boutique\ComptesGestion;
use Appolo\Cms\Boutique\GestionIndisponible;
use Appolo\Cms\Boutique\Panier;
use Appolo\Cms\Mail\Boutique\DemandeEnregistree;
use Appolo\Cms\Models\ClientBoutique;
use Appolo\Cms\Models\Produit;
use Appolo\Cms\Models\Setting;
use Appolo\Cms\Support\AntiSpam;
use Illuminate\Auth\Events\PasswordReset;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Password;
use Illuminate\Support\Str;
use Illuminate\Validation\Rules\Password as RegleMotDePasse;
use Illuminate\Validation\ValidationException;
use Symfony\Component\HttpFoundation\Response;

/**
 * Espace pro de la boutique (/espace-pro) : connexion, demande de compte (SIRET vérifié par la gestion dans SIRENE),
 * mot de passe oublié, compte avec l'état de la demande, les commandes et les factures. Pages non indexées ; tout
 * répond 404 si le module Boutique est désactivé.
 */
class EspaceProController
{
    public const STATUTS_COMMANDE = ['received' => 'Reçue', 'packed' => 'Prête à partir', 'shipped' => 'Expédiée', 'delivered' => 'Livrée', 'cancelled' => 'Annulée', 'returned' => 'Retournée'];

    /** Délai avant de relire dans la gestion une demande encore à valider. */
    private const RELECTURE_MINUTES = 5;

    public function compte(): Response
    {
        $client = $this->client();
        if (! $client) {
            return redirect()->route('espace-pro.connexion');
        }
        if ($client->statut === ClientBoutique::PENDING && (! $client->verifie_at || $client->verifie_at->lt(now()->subMinutes(self::RELECTURE_MINUTES)))) {
            ComptesGestion::relire($client);
        }
        $commandes = null;
        if ($client->estPro()) {
            try {
                $commandes = ComptesGestion::commandes($client);
            } catch (GestionIndisponible $e) {
                report($e);
            }
        }

        return $this->vue('compte', 'Mon compte pro', ['client' => $client, 'commandes' => $commandes]);
    }

    /**
     * Recommander : les articles d'une commande du compte (lue dans la gestion) remis au panier, avec leurs quantités,
     * s'ils sont encore en vente ; le prix est celui du jour, recalculé par la gestion au panier.
     */
    public function recommander(string $reference): RedirectResponse
    {
        $client = $this->client();
        abort_unless($client?->estPro(), 403);
        try {
            $commande = collect(ComptesGestion::commandes($client))->firstWhere('reference', $reference);
        } catch (GestionIndisponible $e) {
            report($e);

            return back()->withErrors(['commande' => 'Commandes momentanément indisponibles : réessayez dans quelques minutes.']);
        }
        abort_if($commande === null, 404);
        $enVente = Panier::codesEnVente();
        $repris = $absents = 0;
        foreach ((array) ($commande['lines'] ?? []) as $ligne) {
            $sku = (string) ($ligne['sku'] ?? '');
            if ($sku !== '' && isset($enVente[$sku])) {
                Panier::ajouter($sku, max(1, (int) ($ligne['quantity'] ?? 1)));
                $repris++;
            } else {
                $absents++;
            }
        }
        if ($repris === 0) {
            return redirect()->route('espace-pro')->withErrors(['commande' => 'Les articles de cette commande ne sont plus en vente en ligne.']);
        }

        return redirect()->route('boutique.panier')->with('statut', 'Commande '.$reference.' remise au panier'.($absents ? ' ('.$absents.' article'.($absents > 1 ? 's' : '').' plus en vente)' : '').' : vérifiez les quantités puis commandez.');
    }

    public function connexion(): Response
    {
        if ($this->client()) {
            return redirect()->route('espace-pro');
        }

        return $this->vue('connexion', (string) (Setting::get('espace_pro_accroche') ?: 'Espace pro'));
    }

    public function connecter(Request $request): RedirectResponse
    {
        abort_unless(Produit::active(), 404);
        $donnees = $request->validate(['email' => ['required', 'email', 'max:190'], 'password' => ['required', 'string', 'max:200']],
            [], ['email' => 'adresse e-mail', 'password' => 'mot de passe']);
        if (! Auth::guard('boutique')->attempt(['email' => mb_strtolower(trim($donnees['email'])), 'password' => $donnees['password']], $request->boolean('souvenir'))) {
            throw ValidationException::withMessages(['email' => 'Adresse e-mail ou mot de passe incorrect.']);
        }
        $request->session()->regenerate();
        Auth::guard('boutique')->user()->forceFill(['connecte_at' => now()])->save();

        return redirect()->intended(route('espace-pro'));
    }

    public function deconnecter(Request $request): RedirectResponse
    {
        Auth::guard('boutique')->logout();
        $request->session()->regenerateToken();

        return redirect('/boutique');
    }

    public function demande(): Response
    {
        if ($this->client()) {
            return redirect()->route('espace-pro');
        }

        return $this->vue('demande', 'Demander un compte pro');
    }

    public function demander(Request $request): RedirectResponse
    {
        abort_unless(Produit::active(), 404);
        if ($motif = AntiSpam::motif($request)) {
            Log::info('Demande de compte pro écartée comme indésirable', ['motif' => $motif]);

            return redirect()->route('espace-pro.connexion')->with('statut', 'Merci : votre demande est enregistrée.');
        }
        $request->merge(['siret' => preg_replace('/\D/', '', (string) $request->input('siret')), 'email' => mb_strtolower(trim((string) $request->input('email')))]);
        $donnees = $request->validate([
            'siret' => ['required', 'digits:14'],
            'societe' => ['required', 'string', 'max:190'],
            'prenom' => ['required', 'string', 'max:100'],
            'nom' => ['required', 'string', 'max:100'],
            'email' => ['required', 'email', 'max:190', 'unique:boutique_clients,email'],
            'telephone' => ['required', 'string', 'max:40'],
            'activite' => ['nullable', 'string', 'max:190'],
            'message' => ['nullable', 'string', 'max:2000'],
            'password' => ['required', 'confirmed', RegleMotDePasse::min(10)],
            'consentement' => ['accepted'],
        ], [
            'email.unique' => 'Un compte existe déjà avec cette adresse : connectez-vous, ou choisissez un nouveau mot de passe.',
            'siret.digits' => 'Le SIRET compte 14 chiffres.',
            'consentement.accepted' => 'Merci de cocher cette case.',
        ], ['societe' => 'raison sociale', 'prenom' => 'prénom', 'telephone' => 'téléphone', 'password' => 'mot de passe']);

        $client = new ClientBoutique(collect($donnees)->except('consentement')->all() + ['statut' => ClientBoutique::PENDING]);
        $client->cle = (string) Str::uuid();
        try {
            $compte = ComptesGestion::demander($client);
        } catch (GestionIndisponible $e) {
            report($e);
            throw ValidationException::withMessages(['siret' => 'Nous ne pouvons pas vérifier votre SIRET pour le moment : réessayez dans quelques minutes.']);
        }
        $client->save();
        ComptesGestion::appliquer($client, $compte);
        Auth::guard('boutique')->login($client);
        $request->session()->regenerate();
        $client->forceFill(['connecte_at' => now(), 'verifie_at' => now()])->save();
        rescue(fn () => Mail::to($client->email)->send(new DemandeEnregistree($client)));

        return redirect()->route('espace-pro')->with('statut', 'Votre demande est enregistrée : nous vous écrivons dès que votre compte pro est ouvert.');
    }

    /** Établissement d'après SIRENE, pour préremplir la demande (le serveur revérifie à l'envoi). */
    public function siret(string $siret): JsonResponse
    {
        abort_unless(Produit::active(), 404);
        $siret = preg_replace('/\D/', '', $siret);
        abort_unless(strlen($siret) === 14, 404);
        try {
            $etablissement = ComptesGestion::siret($siret);
        } catch (GestionIndisponible $e) {
            report($e);

            return response()->json(['message' => 'Vérification momentanément indisponible.'], 503);
        }
        if (! $etablissement) {
            return response()->json(['message' => 'SIRET introuvable dans SIRENE.'], 404);
        }

        return response()->json(['etablissement' => array_intersect_key($etablissement, array_flip(['siret', 'name', 'address', 'postal_code', 'city', 'active']))]);
    }

    public function facture(string $reference): Response
    {
        $client = $this->client();
        abort_unless($client?->estPro(), 404);
        try {
            $commande = collect(ComptesGestion::commandes($client))->firstWhere('reference', $reference);
            abort_unless($commande && ! empty($commande['invoice']), 404);
            $pdf = ComptesGestion::facture($reference);
        } catch (GestionIndisponible $e) {
            report($e);
            abort(503);
        }
        abort_if($pdf === null, 404);
        $numero = preg_replace('/[^A-Za-z0-9-]/', '', (string) ($commande['invoice']['number'] ?? $reference));

        return response($pdf, 200, ['Content-Type' => 'application/pdf', 'Content-Disposition' => 'attachment; filename="'.$numero.'.pdf"', 'X-Robots-Tag' => 'noindex']);
    }

    public function changerMotDePasse(Request $request): RedirectResponse
    {
        $client = $this->client();
        abort_unless($client, 404);
        $donnees = $request->validate([
            'actuel' => ['required', 'current_password:boutique'],
            'password' => ['required', 'confirmed', RegleMotDePasse::min(10)],
        ], ['actuel.current_password' => 'Mot de passe actuel incorrect.'], ['actuel' => 'mot de passe actuel', 'password' => 'nouveau mot de passe']);
        $client->forceFill(['password' => $donnees['password'], 'remember_token' => Str::random(60)])->save();

        return back()->with('statut', 'Mot de passe changé.');
    }

    public function oubli(): Response
    {
        return $this->vue('oubli', 'Mot de passe oublié');
    }

    public function envoyerLien(Request $request): RedirectResponse
    {
        abort_unless(Produit::active(), 404);
        $request->validate(['email' => ['required', 'email', 'max:190']], [], ['email' => 'adresse e-mail']);
        // Même réponse que le compte existe ou non : la page ne dit pas qui a un compte.
        Password::broker('boutique')->sendResetLink(['email' => mb_strtolower(trim((string) $request->input('email')))]);

        return back()->with('statut', 'Si un compte existe avec cette adresse, un lien pour choisir un mot de passe vient de partir.');
    }

    public function nouveau(Request $request, string $jeton): Response
    {
        return $this->vue('nouveau', 'Choisir un mot de passe', ['jeton' => $jeton, 'email' => (string) $request->query('email'), 'invitation' => $request->boolean('invitation')]);
    }

    public function enregistrer(Request $request): RedirectResponse
    {
        abort_unless(Produit::active(), 404);
        $request->validate([
            'jeton' => ['required', 'string'],
            'email' => ['required', 'email'],
            'password' => ['required', 'confirmed', RegleMotDePasse::min(10)],
        ], [], ['password' => 'mot de passe']);
        // Lien de l'invitation d'un compte repris (deux semaines) ou « mot de passe oublié » (une heure) : chacun sa table.
        $etat = Password::broker($request->boolean('invitation') ? 'boutique-invitation' : 'boutique')->reset(
            ['email' => mb_strtolower(trim((string) $request->input('email'))), 'password' => $request->input('password'), 'password_confirmation' => $request->input('password_confirmation'), 'token' => $request->input('jeton')],
            function (ClientBoutique $client, string $motDePasse) {
                $client->forceFill(['password' => $motDePasse, 'remember_token' => Str::random(60)])->save();
                event(new PasswordReset($client));
            },
        );
        if ($etat !== Password::PasswordReset) {
            throw ValidationException::withMessages(['email' => 'Ce lien n\'est plus valable : demandez-en un nouveau.']);
        }

        return redirect()->route('espace-pro.connexion')->with('statut', 'Mot de passe enregistré : vous pouvez vous connecter.');
    }

    private function client(): ?ClientBoutique
    {
        abort_unless(Produit::active(), 404);

        return Auth::guard('boutique')->user();
    }

    private function vue(string $vue, string $titre, array $donnees = []): Response
    {
        abort_unless(Produit::active(), 404);

        return response()->view('cms::espace-pro.'.$vue, $donnees + [
            'titre' => $titre,
            'title' => $titre.' · '.Setting::siteName(),
            'canonical' => url('/espace-pro'),
            'noindex' => true,
        ])->withHeaders(['Cache-Control' => 'no-store, private']);
    }
}
