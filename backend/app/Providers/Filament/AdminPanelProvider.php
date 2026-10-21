<?php

namespace App\Providers\Filament;

use App\Filament\Livewire\DatabaseNotifications;
use App\Http\Middleware\SetSessionLocale;
use Filament\Enums\DatabaseNotificationsPosition;
use Filament\Http\Middleware\Authenticate;
use Filament\Http\Middleware\AuthenticateSession;
use Filament\Http\Middleware\DisableBladeIconComponents;
use Filament\Http\Middleware\DispatchServingFilamentEvent;
use Filament\Navigation\NavigationGroup;
use Filament\Pages\Dashboard;
use Filament\Panel;
use Filament\PanelProvider;
use Filament\View\PanelsRenderHook;
use Illuminate\Cookie\Middleware\AddQueuedCookiesToResponse;
use Illuminate\Cookie\Middleware\EncryptCookies;
use Illuminate\Foundation\Http\Middleware\PreventRequestForgery;
use Illuminate\Routing\Middleware\SubstituteBindings;
use Illuminate\Session\Middleware\StartSession;
use Illuminate\View\Middleware\ShareErrorsFromSession;

class AdminPanelProvider extends PanelProvider
{
    public function panel(Panel $panel): Panel
    {
        return $panel
            ->default()
            ->id('admin')
            ->path('admin')
            ->login()
            ->brandName(config('app.name'))
            ->brandLogo(asset('logo.png'))
            ->brandLogoHeight('3rem')
            ->favicon(asset('favicon.png'))
            ->darkMode()
            /*
             * Bell + unread badge live in the sidebar footer, not the
             * topbar: the two positions are exclusive in Filament
             * (topbar.blade/sidebar.blade each gate on this enum), and the
             * owner asked for the count where they actually navigate.
             */
            ->databaseNotifications(
                livewireComponent: DatabaseNotifications::class,
                position: DatabaseNotificationsPosition::Sidebar,
            )
            ->colors([
                /*
                 * Explicit shade map, not Color::hex(): Filament's generated
                 * palette drifts off-brand (runtime 600 became #4b79e3) and
                 * put the dark-mode CTA at 4.05:1. Values verified through
                 * Filament's own button colour map at 6.25:1 — spec §5 of
                 * audits/2026-10-08-ux-designer-admin-sidebar-spec.md.
                 */
                'primary' => [
                    50 => '#eff6ff',
                    100 => '#dbeafe',
                    200 => '#bfdbfe',
                    300 => '#93c5fd',
                    400 => '#60a5fa',
                    500 => '#2563eb',
                    600 => '#1d4ed8',
                    700 => '#1e40af',
                    800 => '#1e3a8a',
                    900 => '#172554',
                    950 => '#0b1220',
                ],
            ])
            ->navigationGroups([
                /*
                 * String keys are how resources' $navigationGroup strings
                 * match (NavigationManager compares the array key first), so
                 * the labels themselves stay translatable closures.
                 */
                'Listings' => NavigationGroup::make()->label(fn (): string => __('admin.nav.listings')),
                'Locations' => NavigationGroup::make()->label(fn (): string => __('admin.nav.locations')),
                'Leads' => NavigationGroup::make()->label(fn (): string => __('admin.nav.leads')),
                'Settings' => NavigationGroup::make()->label(fn (): string => __('admin.nav.settings')),
            ])
            ->discoverResources(in: app_path('Filament/Resources'), for: 'App\Filament\Resources')
            ->discoverPages(in: app_path('Filament/Pages'), for: 'App\Filament\Pages')
            ->pages([
                Dashboard::class,
            ])
            ->discoverWidgets(in: app_path('Filament/Widgets'), for: 'App\Filament\Widgets')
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
                SetSessionLocale::class,
            ])
            ->authMiddleware([
                Authenticate::class,
            ])
            ->renderHook(
                PanelsRenderHook::STYLES_AFTER,
                fn () => view('filament.panels.admin-chrome'),
            )
            ->renderHook(
                PanelsRenderHook::GLOBAL_SEARCH_AFTER,
                fn () => view('filament.panels.locale-switcher'),
            )
            ->renderHook(
                PanelsRenderHook::SIDEBAR_NAV_START,
                fn () => view('filament.panels.sidebar-notifications'),
            );
    }
}
