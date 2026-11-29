<?php

namespace Appolo\Cms\Jobs;

use Appolo\Cms\Diagnostic\Analyse;
use Appolo\Cms\Gestion\GestionLeads;
use Appolo\Cms\Mail\RapportDiagnostic;
use Appolo\Cms\Models\Demande;
use Appolo\Cms\Models\Diagnostic;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Str;

/**
 * Analyse après la réponse au visiteur (qui attend sur la page de résultat), puis : rapport par e-mail au visiteur,
 * demande « Diagnostic » enregistrée et transmise à APPOLO Gestion (ou par e-mail de secours) pour le rappel sous 48 h.
 */
class LancerDiagnostic implements ShouldQueue
{
    use Queueable;

    public function __construct(public Diagnostic $diagnostic) {}

    public function handle(Analyse $analyse): void
    {
        @set_time_limit(240);
        $d = $this->diagnostic;

        try {
            $r = $analyse->analyser($d->url);
            $d->forceFill(['statut' => 'termine', 'url_finale' => $r['url_finale'], 'score' => $r['score'],
                'resultats' => ['controles' => $r['controles'], 'priorites' => $r['priorites'], 'mesure_google' => $r['mesure_google']], 'termine_le' => now()])->save();
        } catch (\Throwable $e) {
            $message = $e instanceof \RuntimeException ? $e->getMessage() : 'L\'analyse n\'a pas pu aller au bout.';
            if (! $e instanceof \RuntimeException) {
                report($e);
            }
            $d->forceFill(['statut' => 'echec', 'erreur' => Str::limit($message, 480), 'termine_le' => now()])->save();
        }

        if ($d->statut === 'termine') {
            try {
                Mail::to($d->email, trim($d->prenom.' '.$d->nom))->send(new RapportDiagnostic($d));
            } catch (\Throwable $e) {
                Log::error('E-mail du rapport de diagnostic impossible', ['id' => $d->id, 'erreur' => $e->getMessage()]);
            }
        }

        $demande = Demande::create([
            'type' => 'diagnostic',
            'prenom' => $d->prenom, 'nom' => $d->nom, 'email' => $d->email, 'telephone' => $d->telephone, 'societe' => $d->societe,
            'details' => array_filter([
                'Site analysé' => $d->site(),
                'Score' => $d->score !== null ? $d->score.'/100 ('.$d->verdict().')' : null,
                'Résultat' => $d->statut === 'echec' ? 'Analyse impossible : '.$d->erreur : null,
                'Priorités' => collect($d->priorites())->map(fn ($p, $i) => ($i + 1).'. '.$p['libelle'].' : '.$p['valeur'])->implode(' ; ') ?: null,
                'Rapport' => $d->lien(),
            ]),
            'page_source' => $d->page_source,
        ]);
        $d->forceFill(['demande_id' => $demande->id])->save();

        (new TransmettreDemande($demande))->handle(app(GestionLeads::class));
    }
}
