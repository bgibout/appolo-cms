<?php

namespace Appolo\Cms;

use Appolo\Cms\Console\Commands\Administrateur;
use Appolo\Cms\Console\Commands\AnnulerImport;
use Appolo\Cms\Console\Commands\Assets;
use Appolo\Cms\Console\Commands\AuditSeo;
use Appolo\Cms\Console\Commands\Convertir;
use Appolo\Cms\Console\Commands\Exporter;
use Appolo\Cms\Console\Commands\Importer;
use Appolo\Cms\Console\Commands\MettreAJour;
use Appolo\Cms\Console\Commands\RenvoyerDemandes;
use Appolo\Cms\Console\Commands\ReprisePrestaShop;
use Appolo\Cms\Console\Commands\Visuels;
use Appolo\Cms\Filament\CmsPanelProvider;
use Appolo\Cms\Http\Middleware\CanonicalHost;
use Appolo\Cms\Models\ClientBoutique;
use Appolo\Cms\Models\Commande;
use Appolo\Cms\Models\Demande;
use Appolo\Cms\Models\Diagnostic;
use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Console\Scheduling\Schedule;
use Illuminate\Contracts\Http\Kernel;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Blade;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Facades\View;
use Illuminate\Support\ServiceProvider;

/**
 * Point d'entrée d'APPOLO CMS : configuration, migrations, vues (cms::), composants anonymes, routes du site
 * public (après celles de l'appli, la dernière étant le « fallback » des pages), admin Filament, commandes
 * et tâches planifiées. L'appli de départ n'a rien d'autre à déclarer.
 */
class CmsServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->mergeConfigFrom(__DIR__.'/../config/cms.php', 'cms');
        // Comptes pros de la boutique : garde à part de l'admin, mots de passe oubliés dans leur propre table.
        config([
            'auth.guards.boutique' => ['driver' => 'session', 'provider' => 'boutique_clients'],
            'auth.providers.boutique_clients' => ['driver' => 'eloquent', 'model' => ClientBoutique::class],
            'auth.passwords.boutique' => ['provider' => 'boutique_clients', 'table' => 'boutique_mots_de_passe', 'expire' => 60, 'throttle' => 60],
            // Invitation des comptes repris à choisir leur mot de passe : deux semaines, table à part.
            'auth.passwords.boutique-invitation' => ['provider' => 'boutique_clients', 'table' => 'boutique_invitations', 'expire' => 20160, 'throttle' => 0],
        ]);
        $this->app->register(CmsPanelProvider::class);
    }

    public function boot(): void
    {
        $root = dirname(__DIR__);

        $this->loadMigrationsFrom($root.'/database/migrations');
        $this->loadViewsFrom($root.'/resources/views', 'cms');
        Blade::anonymousComponentPath($root.'/resources/views/components');
        View::prependNamespace('errors', $root.'/resources/views/errors');

        // Les routes du paquet passent après celles de l'appli : la dernière est le « fallback » des pages.
        // Webhook d'APPOLO Gestion : signé, sans session ni jeton CSRF (hors groupe « web »).
        $this->app->booted(fn () => $this->app['router']->middleware('throttle:120,1')->group($root.'/routes/webhooks.php'));
        $this->app->booted(fn () => $this->app['router']->middleware('web')->group($root.'/routes/web.php'));

        $this->app->make(Kernel::class)->prependMiddleware(CanonicalHost::class);

        // Formulaires publics (démo, devis, contact) : 5 envois par heure et par adresse IP.
        RateLimiter::for('demandes', fn (Request $request) => Limit::perHour(5)->by($request->ip()));
        // Diagnostic offert : chaque analyse interroge le site visé et Google, 5 par heure et par adresse IP.
        // Espace pro de la boutique : connexions et demandes de compte, SIRET cherché dans SIRENE par la gestion.
        RateLimiter::for('boutique-connexion', fn (Request $request) => [Limit::perMinute(10)->by($request->ip()), Limit::perMinute(5)->by(mb_strtolower((string) $request->input('email')).'|'.$request->ip())]);
        RateLimiter::for('boutique-demande', fn (Request $request) => Limit::perHour(5)->by($request->ip()));
        RateLimiter::for('boutique-paiement', fn (Request $request) => Limit::perHour(20)->by($request->ip()));
        RateLimiter::for('boutique-siret', fn (Request $request) => Limit::perMinute(20)->by($request->ip()));
        RateLimiter::for('diagnostics', fn (Request $request) => Limit::perHour(5)->by($request->ip()));

        if ($this->app->runningInConsole()) {
            $this->commands([Assets::class, AuditSeo::class, RenvoyerDemandes::class, Visuels::class, Exporter::class, Importer::class, AnnulerImport::class, MettreAJour::class, Administrateur::class, Convertir::class, ReprisePrestaShop::class]);
            $this->publishes([$root.'/config/cms.php' => config_path('cms.php')], 'cms-config');
        }

        $this->callAfterResolving(Schedule::class, function (Schedule $schedule) {
            $schedule->command('cms:renvoyer-demandes')->everyFifteenMinutes()->withoutOverlapping();
            // Demandes de plus de trois ans et diagnostics de plus d'un an supprimés (page Confidentialité).
            $schedule->command('model:prune', ['--model' => [Demande::class, Diagnostic::class, Commande::class]])->daily();
        });
    }
}
