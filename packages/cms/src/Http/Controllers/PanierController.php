<?php

namespace Appolo\Cms\Http\Controllers;

use Appolo\Cms\Boutique\CatalogueGestion;
use Appolo\Cms\Boutique\CommandesGestion;
use Appolo\Cms\Boutique\Confirmation;
use Appolo\Cms\Boutique\GestionIndisponible;
use Appolo\Cms\Boutique\Offre;
use Appolo\Cms\Boutique\Panier;
use Appolo\Cms\Models\ClientBoutique;
use Appolo\Cms\Models\Commande;
use Appolo\Cms\Models\Produit;
use Appolo\Cms\Models\Setting;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;
use Symfony\Component\HttpFoundation\Response;

/**
 * Panier, commande et paiement de la boutique. Le site n'envoie à la gestion que des codes et des quantités ; elle
 * calcule prix, port et totaux, ouvre la page de paiement Stripe et crée la commande une fois le paiement reçu.
 * Borne avec abonnement : souscription à part, réservée aux entreprises (SIRET actif). Pages non indexées.
 */
class PanierController
{
    /** Délai pendant lequel la page de retour se recharge seule en attendant la confirmation du paiement. */
    private const ATTENTE_MINUTES = 3;

    public function panier(Request $request): Response
    {
        $this->module();
        Panier::nettoyer();
        [$devis, $erreurs] = $this->devis();

        return $this->vue('panier', 'Mon panier', [
            'devis' => $devis,
            'erreurs' => $erreurs,
            'fiches' => self::fiches(),
            'entreprises' => Panier::entreprisesSeulement(),
            'annule' => $request->boolean('annule'),
        ]);
    }

    public function ajouter(Request $request): RedirectResponse|JsonResponse
    {
        $this->module();
        $donnees = $request->validate(['sku' => ['required', 'string', 'max:60'], 'quantite' => ['nullable', 'integer', 'min:1', 'max:'.Panier::QUANTITE_MAX],
            'options' => ['nullable', 'array', 'max:10'], 'options.*' => ['string', 'max:60']]);
        $produit = Produit::parCode($donnees['sku']);
        $offre = $produit ? Offre::pour($produit, sku: $donnees['sku']) : null;
        abort_unless($offre && $offre['abonnement'] === null && ($offre['prix'] || $offre['prix_pro']), 404);
        $quantite = (int) ($donnees['quantite'] ?? 1);
        Panier::ajouter($donnees['sku'], $quantite);
        // Options cochées dans la formule : une par article acheté.
        $options = self::optionsCochees($produit, $donnees['options'] ?? []);
        foreach ($options as $o) {
            Panier::ajouter($o['sku'], $quantite);
        }
        $message = $produit->codes()[$donnees['sku']].($options ? ' et '.implode(', ', array_column($options, 'titre')).' ajoutés' : ' ajouté').' au panier.';
        if ($request->expectsJson()) {
            return response()->json(['nombre' => Panier::nombre(), 'message' => $message, 'html' => $this->tiroir($produit, $message)])
                ->withHeaders(['Cache-Control' => 'no-store, private']);
        }

        return redirect()->route('boutique.panier')->with('statut', $message);
    }

    /**
     * Tiroir du panier (ajout sans quitter la page) : lignes et total calculés par la gestion, message du port, et une
     * suggestion de la même catégorie, en vente, en stock, pas encore dans le panier, achetable d'un clic.
     */
    private function tiroir(Produit $ajoute, string $message): string
    {
        [$devis, $erreurs] = $this->devis();
        $fiches = self::fiches();
        $suggestion = Produit::enVente()
            ->filter(fn (Produit $p) => $p->categorie_id === $ajoute->categorie_id && ! $p->is($ajoute)
                && ! array_intersect(array_keys($p->codes()), array_keys(Panier::lignes())) && count($p->formulesListe()) < 2)
            ->first(function (Produit $p) {
                $o = Offre::pour($p);

                return $o['connu'] && $o['disponible'] && ! $o['abonnement'] && ($o['prix'] || $o['prix_pro']);
            });

        return view('cms::boutique._tiroir', compact('devis', 'erreurs', 'fiches', 'suggestion', 'message'))->render();
    }

    public function changer(Request $request): RedirectResponse
    {
        $this->module();
        foreach ((array) $request->input('quantites', []) as $sku => $quantite) {
            Panier::changer((string) $sku, (int) $quantite);
        }
        if (filled($retirer = $request->input('retirer'))) {
            Panier::changer((string) $retirer, 0);
        }

        return redirect()->route('boutique.panier');
    }

    public function commande(): Response
    {
        $this->module();
        Panier::nettoyer();
        if (! Panier::lignes()) {
            return redirect()->route('boutique.panier');
        }
        [$devis, $erreurs] = $this->devis();
        if (! $devis) {
            return redirect()->route('boutique.panier');
        }

        return $this->vue('commande', 'Ma commande', ['devis' => $devis, 'client' => Offre::clientConnecte(), 'entreprises' => Panier::entreprisesSeulement()]);
    }

    public function commander(Request $request): RedirectResponse
    {
        $this->module();
        Panier::nettoyer();
        abort_unless(Panier::lignes(), 404);
        $client = Offre::clientConnecte();
        $pro = $client?->estPro();
        $entreprises = ! $pro && Panier::entreprisesSeulement();
        if ($entreprises) {
            $request->merge(['type' => 'entreprise', 'siret' => preg_replace('/\D/', '', (string) $request->input('siret'))]);
        }
        $donnees = $request->validate([
            ...$pro ? [] : self::reglesClient(),
            // Article vendu aux entreprises seulement : SIRET exigé (contrôlé dans SIRENE par la gestion).
            ...$entreprises ? ['siret' => ['required', 'digits:14']] : [],
            ...self::reglesLivraison(),
            'cgv' => ['accepted'],
        ], self::messages() + ['siret.required' => 'Indiquez le SIRET de l\'entreprise : cette commande est réservée aux entreprises.'], self::attributs());

        $commande = Commande::create([
            'type' => Commande::PANIER, 'client_id' => $client?->id,
            'email' => $pro ? $client->email : $donnees['email'],
            'nom' => $pro ? $client->nomComplet() : trim($donnees['prenom'].' '.$donnees['nom']),
            'lignes' => self::lignesNommees(),
        ]);
        $payload = [
            'items' => Panier::pourGestion(),
            'success_url' => route('boutique.suivi', $commande->numero),
            'cancel_url' => route('boutique.panier', ['annule' => 1]),
            'delivery' => self::livraison($donnees, $pro ? $client : null),
            ...$pro ? ['account_id' => $client->cle] : ['customer' => self::client($donnees)],
        ];

        return $this->versStripe($commande, fn () => CommandesGestion::payer($commande, $payload), 'boutique.commande');
    }

    public function abonnement(Request $request, string $produit): Response
    {
        $this->module();
        [$fiche, $sku] = $this->produitAbonnement($produit, $request->query('formule'));
        $coches = array_column(self::optionsCochees($fiche, (array) $request->query('options', [])), 'sku');

        return $this->vue('abonnement', 'Souscrire : '.$fiche->codes()[$sku], ['produit' => $fiche, 'offre' => Offre::pour($fiche, sku: $sku), 'client' => Offre::clientConnecte(),
            'optionsOffre' => Offre::options($fiche), 'coches' => old('options', $coches)]);
    }

    public function souscrire(Request $request, string $produit): RedirectResponse
    {
        $this->module();
        [$fiche, $sku] = $this->produitAbonnement($produit, $request->query('formule'));
        $client = Offre::clientConnecte();
        $pro = $client?->estPro();
        $request->merge(['siret' => preg_replace('/\D/', '', (string) $request->input('siret'))]);
        $donnees = $request->validate([
            ...$pro ? [] : [
                'siret' => ['required', 'digits:14'],
                'societe' => ['required', 'string', 'max:190'],
                'prenom' => ['required', 'string', 'max:100'],
                'nom' => ['required', 'string', 'max:100'],
                'email' => ['required', 'email', 'max:190'],
                'telephone' => ['required', 'string', 'max:30'],
            ],
            ...self::reglesLivraison(),
            'cgv' => ['accepted'],
            'engagement' => ['accepted'],
            'options' => ['nullable', 'array', 'max:10'], 'options.*' => ['string', 'max:60'],
        ], self::messages() + ['engagement.accepted' => 'Merci de confirmer l\'engagement de l\'abonnement.'], self::attributs());

        $commande = Commande::create([
            'type' => Commande::ABONNEMENT, 'client_id' => $client?->id,
            'email' => $pro ? $client->email : $donnees['email'],
            'nom' => $pro ? $client->nomComplet() : trim($donnees['prenom'].' '.$donnees['nom']),
            'lignes' => [['sku' => $sku, 'label' => $fiche->codes()[$sku], 'quantity' => 1],
                ...array_map(fn (array $o) => ['sku' => $o['sku'], 'label' => $o['titre'], 'quantity' => 1], $options = self::optionsCochees($fiche, $donnees['options'] ?? []))],
        ]);
        $retour = [$fiche->slug, ...($sku !== $fiche->sku ? ['formule' => $sku] : [])];
        $payload = [
            'sku' => $sku,
            ...$options ? ['options' => array_column($options, 'sku')] : [],
            'success_url' => route('boutique.suivi', $commande->numero),
            'cancel_url' => route('boutique.abonnement', $retour),
            'delivery' => self::livraison($donnees + ['type' => 'entreprise'], $pro ? $client : null),
            ...$pro ? ['account_id' => $client->cle] : ['customer' => [
                'external_id' => CommandesGestion::identifiantVisiteur($donnees['email'], $donnees['siret']),
                'name' => $donnees['societe'], 'company_name' => $donnees['societe'], 'siret' => $donnees['siret'],
                'first_name' => $donnees['prenom'], 'last_name' => $donnees['nom'], 'email' => $donnees['email'], 'phone' => $donnees['telephone'],
            ]],
        ];

        return $this->versStripe($commande, fn () => CommandesGestion::souscrire($commande, $payload), 'boutique.abonnement', $retour);
    }

    /** Retour du paiement : état relu dans la gestion (jamais sur la foi du navigateur). */
    public function suivi(Request $request, string $numero): Response
    {
        $this->module();
        $commande = Commande::query()->where('numero', $numero)->firstOrFail();
        $client = Offre::clientConnecte();
        abort_unless(in_array($commande->numero, (array) $request->session()->get('boutique.commandes', []), true)
            || ($client && $commande->client_id === $client->id), 404);
        if (! $commande->estPayee()) {
            try {
                if ($etat = CommandesGestion::etat($commande)) {
                    $commande = Confirmation::appliquer($commande, $etat);
                }
            } catch (GestionIndisponible $e) {
                report($e);
            }
        }
        if ($commande->estPayee() && $commande->type === Commande::PANIER) {
            Panier::vider();
        }
        $attente = $commande->statut === Commande::A_PAYER && $commande->created_at->gt(now()->subMinutes(self::ATTENTE_MINUTES + 30));

        return $this->vue('suivi', $commande->estPayee() ? 'Merci pour votre commande' : 'Votre commande', [
            'commande' => $commande,
            'rafraichir' => $attente && $commande->updated_at->gt(now()->subMinutes(self::ATTENTE_MINUTES)) ? 5 : null,
        ]);
    }

    /** @param  callable(): array{url: string}  $paiement */
    private function versStripe(Commande $commande, callable $paiement, string $retour, array $parametres = []): RedirectResponse
    {
        try {
            $page = $paiement();
        } catch (ValidationException $e) {
            $commande->delete();
            throw $e;
        } catch (GestionIndisponible $e) {
            report($e);
            $commande->delete();

            return redirect()->route($retour, $parametres)->withInput()
                ->withErrors(['gestion' => 'Le paiement en ligne est momentanément indisponible : réessayez dans quelques minutes.']);
        }
        if (filled($page['amount_ttc'] ?? null)) {
            $commande->forceFill(['montant_ttc' => $page['amount_ttc']])->save();
        }
        session()->push('boutique.commandes', $commande->numero);

        return redirect()->away((string) $page['url']);
    }

    /** @return list<array{sku: string, label: string, quantity: int}> lignes du panier avec le nom des fiches */
    private static function lignesNommees(): array
    {
        $titres = Panier::codesEnVente();

        return array_map(fn (array $l) => $l + ['label' => (string) ($titres[$l['sku']] ?? $l['sku'])], Panier::pourGestion());
    }

    /** @return array{0: ?array, 1: list<string>} devis de la gestion, ou erreurs à montrer */
    private function devis(): array
    {
        if (! Panier::lignes()) {
            return [null, []];
        }
        try {
            return [CommandesGestion::devis(Panier::pourGestion(), Offre::clientConnecte(), Panier::entreprisesSeulement()), []];
        } catch (ValidationException $e) {
            return [null, $e->validator->errors()->all()];
        } catch (GestionIndisponible $e) {
            report($e);

            return [null, ['Prix momentanément indisponibles : réessayez dans quelques minutes.']];
        }
    }

    /** @return array<string, Produit> fiche de chaque code du panier (le sien ou celui d'une de ses formules) */
    private static function fiches(): array
    {
        $fiches = [];
        foreach (Produit::enVente() as $produit) {
            foreach (array_keys($produit->codes()) as $sku) {
                $fiches[$sku] ??= $produit;
            }
        }

        return array_intersect_key($fiches, Panier::lignes());
    }

    /** @return list<array{sku: string, titre: string, description: string, prix: string}> options de la fiche cochées (codes inconnus ignorés) */
    private static function optionsCochees(Produit $produit, array $codes): array
    {
        $codes = array_filter($codes, 'is_string');

        return array_values(array_filter(Offre::options($produit), fn (array $o) => in_array($o['sku'], $codes, true)));
    }

    /** @return array{0: Produit, 1: string} fiche et code de l'offre avec abonnement (le sien ou celui d'une formule) */
    private function produitAbonnement(string $slug, mixed $formule = null): array
    {
        $produit = Produit::enVente(Produit::query()->where('slug', $slug))->first();
        $sku = is_string($formule) && $produit && array_key_exists($formule, $produit->codes()) ? $formule : $produit?->sku;
        abort_unless($produit && ! empty(CatalogueGestion::article($sku)['subscription']), 404);
        // Comme l'achat : pas de souscription tant que la gestion n'a rien en stock à expédier.
        abort_unless(Offre::pour($produit, sku: $sku)['disponible'], 404);

        return [$produit, $sku];
    }

    private function module(): void
    {
        abort_unless(Produit::active(), 404);
    }

    /** @return array<string, list<mixed>> acheteur sans compte pro validé : particulier ou entreprise */
    private static function reglesClient(): array
    {
        return [
            'type' => ['required', 'in:particulier,entreprise'],
            'societe' => ['required_if:type,entreprise', 'nullable', 'string', 'max:190'],
            'siret' => ['nullable', 'regex:/^\d{14}$/'],
            'prenom' => ['required', 'string', 'max:100'],
            'nom' => ['required', 'string', 'max:100'],
            'email' => ['required', 'email', 'max:190'],
            'telephone' => ['required', 'string', 'max:30'],
            'adresse' => ['required', 'string', 'max:190'],
            'adresse2' => ['nullable', 'string', 'max:190'],
            'code_postal' => ['required', 'regex:/^\d{5}$/'],
            'ville' => ['required', 'string', 'max:120'],
        ];
    }

    /** @return array<string, list<mixed>> livraison en France métropolitaine (autre adresse que celle de facturation au besoin) */
    private static function reglesLivraison(): array
    {
        $autre = request()->boolean('autre_adresse') || request()->routeIs('boutique.souscrire') || Offre::clientConnecte()?->estPro();

        return [
            'livraison_nom' => [$autre ? 'required' : 'nullable', 'string', 'max:190'],
            'livraison_adresse' => [$autre ? 'required' : 'nullable', 'string', 'max:190'],
            'livraison_adresse2' => ['nullable', 'string', 'max:190'],
            'livraison_code_postal' => [$autre ? 'required' : 'nullable', 'regex:/^(?!(97|98))\d{5}$/'],
            'livraison_ville' => [$autre ? 'required' : 'nullable', 'string', 'max:120'],
            'livraison_telephone' => ['nullable', 'string', 'max:30'],
            'commentaire' => ['nullable', 'string', 'max:1000'],
        ];
    }

    /** Adresse de livraison : celle saisie à part, sinon l'adresse de facturation de l'acheteur. */
    private static function livraison(array $d, ?ClientBoutique $pro): array
    {
        $aPart = filled($d['livraison_adresse'] ?? null);

        return array_filter([
            'name' => $aPart ? $d['livraison_nom'] : (filled($d['societe'] ?? null) ? $d['societe'] : trim(($d['prenom'] ?? '').' '.($d['nom'] ?? ''))),
            'address_line1' => $aPart ? $d['livraison_adresse'] : ($d['adresse'] ?? null),
            'address_line2' => $aPart ? ($d['livraison_adresse2'] ?? null) : ($d['adresse2'] ?? null),
            'postal_code' => $aPart ? $d['livraison_code_postal'] : ($d['code_postal'] ?? null),
            'city' => $aPart ? $d['livraison_ville'] : ($d['ville'] ?? null),
            'phone' => ($d['livraison_telephone'] ?? null) ?: ($d['telephone'] ?? null) ?: $pro?->telephone,
            'email' => $pro?->email ?? ($d['email'] ?? null),
            'comment' => $d['commentaire'] ?? null,
        ], fn ($v) => filled($v));
    }

    /** Acheteur sans compte, tel que la gestion le retrouve ou le crée (particulier, ou entreprise par son SIRET). */
    private static function client(array $d): array
    {
        $entreprise = $d['type'] === 'entreprise';

        return array_filter([
            'external_id' => CommandesGestion::identifiantVisiteur($d['email'], $entreprise ? ($d['siret'] ?? null) : null),
            'name' => $entreprise ? $d['societe'] : trim($d['prenom'].' '.$d['nom']),
            'first_name' => $d['prenom'], 'last_name' => $d['nom'],
            'company_name' => $entreprise ? $d['societe'] : null,
            'siret' => $entreprise ? ($d['siret'] ?? null) : null,
            'email' => $d['email'], 'phone' => $d['telephone'],
            'address_line1' => $d['adresse'], 'address_line2' => $d['adresse2'] ?? null,
            'postal_code' => $d['code_postal'], 'city' => $d['ville'],
        ], fn ($v) => filled($v));
    }

    private static function messages(): array
    {
        return [
            'cgv.accepted' => 'Merci d\'accepter les conditions générales de vente.',
            'code_postal.regex' => 'Code postal à 5 chiffres.',
            'livraison_code_postal.regex' => 'Livraison en France métropolitaine seulement (code postal à 5 chiffres).',
            'siret.regex' => 'Le SIRET compte 14 chiffres.',
            'societe.required_if' => 'Indiquez la raison sociale.',
        ];
    }

    private static function attributs(): array
    {
        return ['societe' => 'raison sociale', 'prenom' => 'prénom', 'telephone' => 'téléphone', 'code_postal' => 'code postal',
            'livraison_nom' => 'nom du destinataire', 'livraison_adresse' => 'adresse de livraison', 'livraison_code_postal' => 'code postal de livraison', 'livraison_ville' => 'ville de livraison'];
    }

    private function vue(string $vue, string $titre, array $donnees = []): Response
    {
        return response()->view('cms::boutique.'.$vue, $donnees + [
            'titre' => $titre,
            'rubrique' => (string) Setting::get('boutique_titre'),
            'title' => $titre.' · '.Setting::siteName(),
            'canonical' => url('/boutique/panier'),
            'noindex' => true,
        ])->withHeaders(['Cache-Control' => 'no-store, private']);
    }
}
