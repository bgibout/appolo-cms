<?php

namespace Appolo\Cms\Gestion;

use Appolo\Cms\Models\Demande;
use Appolo\Cms\Models\Setting;
use Illuminate\Support\Facades\Http;

/**
 * Envoi des demandes du site vers APPOLO Gestion : POST /prospects/{société}, signé en HMAC-SHA256
 * (notice côté Gestion : docs/formulaires-prospects.md). Gestion crée une opportunité « Piste »
 * (responsable des nouvelles demandes) ou ajoute la demande à l'opportunité ouverte de même origine.
 * Gestion n'a pas de notion de produit : la source (GESTION_LEADS_SOURCE, sinon le domaine du site) et le sujet
 * « Démo {nom du site} » / « Devis {nom du site} » permettent de repérer les demandes de chaque site.
 */
class GestionLeads
{
    public function configured(): bool
    {
        return filled(config('cms.gestion.url')) && filled(config('cms.gestion.secret'));
    }

    /** Envoie la demande et note le résultat sur elle. Renvoie vrai si Gestion l'a acceptée. */
    public function push(Demande $demande): bool
    {
        if (! $this->configured()) {
            $demande->forceFill(['gestion_status' => 'non-configure'])->save();

            return false;
        }

        $body = json_encode($this->payload($demande), JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR);
        $time = (string) time();
        $demande->increment('gestion_attempts');

        try {
            $response = Http::timeout(10)
                ->withHeaders([
                    'Accept' => 'application/json',
                    'X-Appolo-Timestamp' => $time,
                    'X-Appolo-Signature' => 'sha256='.hash_hmac('sha256', $time.'.'.$body, (string) config('cms.gestion.secret')),
                ])
                ->withBody($body, 'application/json')
                ->post((string) config('cms.gestion.url'));
        } catch (\Throwable $e) {
            return $this->fail($demande, 'Gestion injoignable : '.$e->getMessage());
        }

        if (! $response->successful()) {
            return $this->fail($demande, 'Réponse '.$response->status().' : '.mb_substr($response->body(), 0, 500));
        }

        $demande->forceFill([
            'gestion_status' => 'envoyee',
            'gestion_opportunity_id' => $response->json('id'),
            'gestion_error' => null,
            'gestion_sent_at' => now(),
        ])->save();

        return true;
    }

    /** @return array<string, string> */
    public function payload(Demande $demande): array
    {
        $devis = $demande->type === 'devis';
        $nom = Setting::siteName();
        $lignes = [($devis ? 'Demande de devis ' : 'Demande de démo ').$nom.'.'];
        foreach ($demande->details() as $libelle => $valeur) {
            $lignes[] = $libelle.' : '.$valeur;
        }
        if (filled($demande->message)) {
            $lignes[] = "\nMessage :\n".$demande->message;
        }

        return array_filter([
            'source' => (string) (config('cms.gestion.source') ?: parse_url((string) config('app.url'), PHP_URL_HOST)),
            'name' => $demande->nomComplet(),
            'email' => $demande->email,
            'phone' => $demande->telephone,
            'company' => $demande->societe,
            'subject' => ($devis ? 'Devis ' : 'Démo ').$nom,
            'message' => implode("\n", $lignes),
            'url' => $demande->page_source ? rtrim((string) config('app.url'), '/').$demande->page_source : null,
        ], fn ($v) => filled($v));
    }

    private function fail(Demande $demande, string $error): bool
    {
        $demande->forceFill(['gestion_status' => 'echec', 'gestion_error' => $error])->save();
        report(new \RuntimeException('Envoi vers APPOLO Gestion impossible (demande '.$demande->id.') : '.$error));

        return false;
    }
}
