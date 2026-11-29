<?php

namespace Appolo\Cms\Gestion;

use Appolo\Cms\Models\Demande;
use Appolo\Cms\Models\Setting;
use Appolo\Cms\Support\Integrations;
use Illuminate\Support\Facades\Http;

/**
 * Destination « appli » des formulaires : chaque demande part aussi, en JSON structuré, vers une adresse de
 * l'application reliée au site (ex. le suivi des prospects de portail.pro). Même signature que pour APPOLO Gestion :
 * en-têtes X-Appolo-Timestamp et X-Appolo-Signature = « sha256= » + HMAC-SHA256(timestamp + "." + corps, secret).
 * X-Appolo-Demande (domaine/numéro) reste le même d'un renvoi à l'autre : l'appli s'en sert pour ne pas doubler.
 * Notice pour l'appli qui reçoit : docs/formulaires-appli.md du dépôt du CMS.
 */
class EnvoiAppli
{
    public const FORMAT = 'appolo-cms/demande-1';

    public function configured(): bool
    {
        return filled(Integrations::appliUrl()) && filled(Integrations::appliSecret());
    }

    /** Envoie la demande et note le résultat sur elle. Renvoie vrai si l'appli l'a acceptée (réponse 2xx). */
    public function push(Demande $demande): bool
    {
        if (! $this->configured()) {
            return false;
        }

        $body = json_encode($this->payload($demande), JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR);
        $time = (string) time();
        $demande->increment('appli_attempts');

        try {
            $response = Http::timeout(10)
                ->withHeaders([
                    'Accept' => 'application/json',
                    'X-Appolo-Timestamp' => $time,
                    'X-Appolo-Signature' => 'sha256='.hash_hmac('sha256', $time.'.'.$body, (string) Integrations::appliSecret()),
                    'X-Appolo-Demande' => self::identifiant($demande),
                ])
                ->withBody($body, 'application/json')
                ->post((string) Integrations::appliUrl());
        } catch (\Throwable $e) {
            return $this->fail($demande, Integrations::appliNom().' injoignable : '.$e->getMessage());
        }

        if (! $response->successful()) {
            return $this->fail($demande, 'Réponse '.$response->status().' : '.mb_substr($response->body(), 0, 500));
        }

        $reference = $response->json('id');
        $demande->forceFill([
            'appli_status' => 'envoyee',
            'appli_reference' => is_scalar($reference) ? mb_substr((string) $reference, 0, 80) : null,
            'appli_error' => null,
            'appli_sent_at' => now(),
        ])->save();

        return true;
    }

    public static function identifiant(Demande $demande): string
    {
        return parse_url((string) config('app.url'), PHP_URL_HOST).'/'.$demande->id;
    }

    /** Corps envoyé : champs fixes séparés, champs propres au formulaire dans `details` (libellé → valeur). */
    public function payload(Demande $demande): array
    {
        $base = rtrim((string) config('app.url'), '/');

        return [
            'format' => self::FORMAT,
            'id' => self::identifiant($demande),
            'type' => $demande->type,
            'intitule' => $demande->intitule(),
            'site' => ['nom' => Setting::siteName(), 'url' => $base],
            'contact' => [
                'prenom' => $demande->prenom,
                'nom' => $demande->nom,
                'email' => $demande->email,
                'telephone' => $demande->telephone,
                'societe' => $demande->societe,
                'fonction' => $demande->fonction,
            ],
            'message' => $demande->message,
            'details' => (object) array_map(fn ($v) => is_array($v) ? array_values($v) : $v, (array) $demande->details),
            'page' => $demande->page_source ? $base.$demande->page_source : null,
            'origine' => $demande->origine,
            'bouton' => $demande->bouton,
            'recue_le' => $demande->created_at?->toIso8601String(),
        ];
    }

    private function fail(Demande $demande, string $error): bool
    {
        $demande->forceFill(['appli_status' => 'echec', 'appli_error' => $error])->save();
        report(new \RuntimeException('Envoi vers l\'application reliée impossible (demande '.$demande->id.') : '.$error));

        return false;
    }
}
