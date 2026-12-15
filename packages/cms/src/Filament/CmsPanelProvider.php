<?php

namespace Appolo\Cms\Filament;

use Appolo\Cms\Models\Setting;
use Filament\Http\Middleware\Authenticate;
use Filament\Http\Middleware\AuthenticateSession;
use Filament\Http\Middleware\DisableBladeIconComponents;
use Filament\Http\Middleware\DispatchServingFilamentEvent;
use Filament\Pages\Dashboard;
use Filament\Panel;
use Filament\PanelProvider;
use Filament\Support\Colors\Color;
use Filament\View\PanelsRenderHook;
use Filament\Widgets\AccountWidget;
use Illuminate\Cookie\Middleware\AddQueuedCookiesToResponse;
use Illuminate\Cookie\Middleware\EncryptCookies;
use Illuminate\Foundation\Http\Middleware\PreventRequestForgery;
use Illuminate\Routing\Middleware\SubstituteBindings;
use Illuminate\Session\Middleware\StartSession;
use Illuminate\View\Middleware\ShareErrorsFromSession;

/** Admin du site (/admin) : pages, guides, médiathèque, menus, demandes, redirections, réglages et comptes. */
class CmsPanelProvider extends PanelProvider
{
    public function panel(Panel $panel): Panel
    {
        $dir = dirname(__DIR__);

        return $panel
            ->default()
            ->id('admin')
            ->path('admin')
            ->renderHook(PanelsRenderHook::BODY_END, fn () => view('cms::admin.apercu-assets'))
            ->login()
            ->passwordReset()
            ->brandName(fn () => rescue(fn () => Setting::siteName(), 'APPOLO CMS', report: false).' · site')
            ->colors(['primary' => Color::hex((string) config('cms.admin_color', '#1f5fbf'))])
            ->navigationGroups(['Contenus', 'Boutique', 'Configuration', 'Administration'])
            ->sidebarCollapsibleOnDesktop()
            ->discoverResources(in: $dir.'/Filament/Resources', for: 'Appolo\\Cms\\Filament\\Resources')
            ->discoverPages(in: $dir.'/Filament/Pages', for: 'Appolo\\Cms\\Filament\\Pages')
            ->pages([Dashboard::class])
            ->widgets([AccountWidget::class, Widgets\ATraiter::class, Widgets\EtatDuSite::class])
            ->middleware([
                EncryptCookies::class,
                AddQueuedCookiesToResponse::class,
                StartSession::class,
                AuthenticateSession::class,
                ShareErrorsFromSession::class,
                PreventRequestForgery::class,
                SubstituteBindings::class,
                DisableBladeIconComponents::class,
                DispatchServingFilamentEvent::class,
            ])
            ->authMiddleware([Authenticate::class]);
    }
}
