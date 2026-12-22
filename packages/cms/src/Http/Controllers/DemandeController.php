<?php

namespace Appolo\Cms\Http\Controllers;

use Appolo\Cms\Blocks\Formulaire;
use Appolo\Cms\Jobs\TransmettreDemande;
use Appolo\Cms\Models\Demande;
use Appolo\Cms\Models\Page;
use Appolo\Cms\Support\AntiSpam;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;

/**
 * Demandes de démo, de devis et de contact : validées, enregistrées (admin › Demandes), puis transmises à APPOLO Gestion
 * après la réponse au visiteur, ou à défaut par e-mail à l'équipe. Anti-spam sans captcha tiers (Appolo\Cms\Support\AntiSpam) :
 * champ piège, délai minimal de remplissage, alphabets étrangers, liens ; 5 envois par heure et par adresse IP.
 */
class DemandeController
{
    public function store(Request $request, string $type): RedirectResponse
    {
        $merci = $this->merci($request, $type);

        // Envoi de robot : le visiteur voit la page de remerciement, rien n'est enregistré ni transmis.
        if ($motif = AntiSpam::motif($request)) {
            Log::info('Formulaire « '.Demande::INTITULES[$type].' » écarté comme indésirable', ['motif' => $motif]);

            return $merci;
        }

        // Structure réglée dans le bloc, relue dans la page (jamais dans ce que le navigateur envoie).
        $bloc = $this->bloc($request);
        $contact = $type === 'contact';
        $telRequis = empty($bloc['sans_telephone']) && ($bloc['telephone_obligatoire'] ?? $type === 'demo');
        $socRequise = empty($bloc['sans_societe']) && ($bloc['societe_obligatoire'] ?? ! $contact);
        $data = $request->validate([
            'prenom' => ['required', 'string', 'max:80'],
            'nom' => ['required', 'string', 'max:80'],
            'email' => ['required', 'email', 'max:180'],
            'telephone' => [$telRequis ? 'required' : 'nullable', 'string', 'max:30', 'regex:/^[0-9 +().-]{6,30}$/'],
            'societe' => [$socRequise ? 'required' : 'nullable', 'string', 'max:160'],
            'fonction' => ['nullable', 'string', 'max:120'],
            'message' => [$contact ? 'required' : 'nullable', 'string', 'max:5000'],
            'consentement' => ['accepted'],
            ...Formulaire::extraRules($bloc),
        ], [
            'telephone.required' => 'Indiquez un numéro pour que nous puissions vous rappeler.',
            'telephone.regex' => 'Ce numéro de téléphone ne semble pas valide.',
            'message.required' => 'Écrivez-nous quelques mots.',
            'consentement.accepted' => 'Cochez la case pour que nous puissions traiter votre demande.',
        ], [
            'prenom' => 'prénom', 'societe' => 'structure', 'telephone' => 'téléphone',
        ]);
        $details = Formulaire::extraValues($bloc, $data);
        $data = array_intersect_key($data, array_flip(['prenom', 'nom', 'email', 'telephone', 'societe', 'fonction', 'message']));

        $demande = Demande::create($data + [
            'type' => $type,
            'details' => $details ?: null,
            'page_source' => $this->chemin($request->headers->get('referer')),
            'origine' => $this->chemin($request->input('origine')),
            'bouton' => mb_substr(trim((string) $request->input('bouton')), 0, 160) ?: null,
        ]);

        TransmettreDemande::dispatchAfterResponse($demande);

        return $merci->with('demande_prenom', $demande->prenom);
    }

    /**
     * Données du bloc Formulaire d'où vient l'envoi (page publiée et rang du bloc parmi ses formulaires), sinon rien :
     * le formulaire garde alors ses seuls champs fixes.
     *
     * @return array<string, mixed>
     */
    private function bloc(Request $request): array
    {
        $page = Page::published()->whereKey((int) $request->input('page'))->first();
        $bloc = $page ? collect($page->blocks ?? [])->where('type', 'formulaire')->values()->get((int) $request->input('bloc')) : null;

        return (array) ($bloc['data'] ?? []);
    }

    /** Page de remerciement choisie dans le bloc, sinon /demo/merci ou /devis/merci, sinon retour au formulaire. */
    private function merci(Request $request, string $type): RedirectResponse
    {
        $page = Page::published()->whereKey((int) $request->input('merci'))->first()
            ?? Page::published()->where('path', "/$type/merci")->first();

        return $page ? redirect($page->path) : redirect()->to(url()->previous().'#formulaire')->with('demande_envoyee', $type);
    }

    /** Ne garde que le chemin d'une adresse du site (ni hôte tiers, ni paramètres). */
    private function chemin(?string $url): ?string
    {
        if (blank($url)) {
            return null;
        }
        $host = parse_url($url, PHP_URL_HOST);
        if ($host && $host !== request()->getHost()) {
            return null;
        }
        $path = parse_url($url, PHP_URL_PATH);

        return is_string($path) && str_starts_with($path, '/') ? mb_substr($path, 0, 255) : null;
    }
}
