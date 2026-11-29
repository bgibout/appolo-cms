<?php

namespace Appolo\Cms\Http\Controllers;

use Appolo\Cms\Diagnostic\AdressePublique;
use Appolo\Cms\Jobs\LancerDiagnostic;
use Appolo\Cms\Models\Diagnostic;
use Appolo\Cms\Models\Setting;
use Appolo\Cms\Support\AntiSpam;
use Appolo\Cms\Support\Integrations;
use Appolo\Cms\Support\Modules;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Validation\ValidationException;

/**
 * Diagnostic offert : le formulaire du bloc « Diagnostic » crée l'analyse, lancée après la réponse ; le visiteur
 * attend sur la page de résultat, qui se recharge seule jusqu'au rapport. Garde-fous : anti-spam des formulaires,
 * 5 analyses par heure et par adresse IP, quelques-unes par jour et par e-mail, adresses publiques uniquement.
 */
class DiagnosticController
{
    public function store(Request $request): RedirectResponse
    {
        // Module désactivé (Configuration › Modules) : l'adresse n'existe pas. Les résultats déjà envoyés restent lisibles.
        abort_unless(Modules::actif('diagnostic'), 404);
        if ($motif = AntiSpam::motif($request)) {
            Log::info('Diagnostic écarté comme indésirable', ['motif' => $motif]);

            return redirect()->to(url()->previous().'#diagnostic');
        }

        $data = $request->validate([
            'site' => ['required', 'string', 'max:400'],
            'prenom' => ['required', 'string', 'max:80'],
            'nom' => ['required', 'string', 'max:80'],
            'email' => ['required', 'email', 'max:180'],
            'telephone' => ['nullable', 'string', 'max:30', 'regex:/^[0-9 +().-]{6,30}$/'],
            'societe' => ['nullable', 'string', 'max:160'],
            'consentement' => ['accepted'],
        ], [
            'site.required' => 'Indiquez l\'adresse de votre site.',
            'telephone.regex' => 'Ce numéro de téléphone ne semble pas valide.',
            'consentement.accepted' => 'Cochez la case pour que nous puissions vous envoyer le rapport.',
        ], ['prenom' => 'prénom', 'societe' => 'structure', 'telephone' => 'téléphone']);

        $url = AdressePublique::normaliser($data['site']);
        if (! $url || ! AdressePublique::ip($url)) {
            throw ValidationException::withMessages(['site' => 'Cette adresse ne mène pas à un site public. Vérifiez-la (par exemple www.votre-site.fr).']);
        }

        $cle = 'diagnostic:'.mb_strtolower($data['email']);
        if (RateLimiter::tooManyAttempts($cle, max(1, Integrations::diagnosticsParEmail()))) {
            throw ValidationException::withMessages(['email' => 'Vous avez déjà demandé plusieurs diagnostics aujourd\'hui. Écrivez-nous si vous en voulez un autre.']);
        }
        RateLimiter::hit($cle, 86400);

        $diagnostic = Diagnostic::create([
            'url' => $url,
            'prenom' => $data['prenom'], 'nom' => $data['nom'], 'email' => $data['email'],
            'telephone' => $data['telephone'] ?? null, 'societe' => $data['societe'] ?? null,
            'page_source' => $this->chemin($request->headers->get('referer')),
        ]);
        LancerDiagnostic::dispatchAfterResponse($diagnostic);

        return redirect()->route('diagnostics.show', $diagnostic->uuid);
    }

    public function show(string $uuid): Response
    {
        $diagnostic = Diagnostic::where('uuid', $uuid)->firstOrFail();
        $enCours = $diagnostic->enCours();

        return response()->view('cms::diagnostic.show', [
            'diagnostic' => $diagnostic,
            'enCours' => $enCours,
            'title' => 'Diagnostic de '.$diagnostic->site().' · '.Setting::siteName(),
            'description' => null,
            'canonical' => $diagnostic->lien(),
            'noindex' => true,
            'rafraichir' => $enCours ? 4 : null,
        ])->withHeaders(['X-Robots-Tag' => 'noindex, nofollow']);
    }

    /** Ne garde que le chemin d'une adresse du site (ni hôte tiers, ni paramètres). */
    private function chemin(?string $url): ?string
    {
        if (blank($url) || (($host = parse_url($url, PHP_URL_HOST)) && $host !== request()->getHost())) {
            return null;
        }
        $path = parse_url($url, PHP_URL_PATH);

        return is_string($path) && str_starts_with($path, '/') ? mb_substr($path, 0, 255) : null;
    }
}
