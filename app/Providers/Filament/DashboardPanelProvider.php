<?php

namespace App\Providers\Filament;

use Filament\Http\Middleware\Authenticate;
use Filament\Http\Middleware\AuthenticateSession;
use Filament\Http\Middleware\DisableBladeIconComponents;
use Filament\Http\Middleware\DispatchServingFilamentEvent;
use Filament\Pages;
use Filament\Panel;
use Filament\PanelProvider;
use Filament\Support\Colors\Color;
use Filament\Widgets;
use Illuminate\Cookie\Middleware\AddQueuedCookiesToResponse;
use Illuminate\Cookie\Middleware\EncryptCookies;
use Illuminate\Foundation\Http\Middleware\VerifyCsrfToken;
use Illuminate\Routing\Middleware\SubstituteBindings;
use Illuminate\Session\Middleware\StartSession;
use Illuminate\View\Middleware\ShareErrorsFromSession;

class DashboardPanelProvider extends PanelProvider
{
    public function panel(Panel $panel): Panel
    {
        return $panel
            ->id('dashboard')
            ->path('app')
            ->login(\App\Filament\Auth\Login::class)
            ->registration(\App\Filament\Pages\Auth\Register::class)
            ->profile()
            ->emailVerification()
            ->passwordReset()
            ->colors([
                'primary' => Color::Sky,
            ])
            ->brandName('Soluciones Edgar')
            ->brandLogo(fn () => '/images/logo.png')
            ->darkModeBrandLogo(fn () => '/images/logo-dark.png')
            ->brandLogoHeight('2.75rem')
            ->sidebarWidth('16rem')
            ->sidebarCollapsibleOnDesktop(true)
            ->maxContentWidth(\Filament\Support\Enums\MaxWidth::Full)
            ->favicon(fn () => '/images/favicon-32x32.png')
            ->databaseNotifications()
            ->databaseNotificationsPolling('10s')
            ->viteTheme('resources/css/app.css')
            ->renderHook(
                \Filament\View\PanelsRenderHook::HEAD_END,
                fn () => view('filament.components.responsive-sidebar')
            )
            ->renderHook(
                \Filament\View\PanelsRenderHook::TOPBAR_START,
                fn () => view('filament.components.mobile-brand')
            )
            ->renderHook(
                \Filament\View\PanelsRenderHook::SIMPLE_PAGE_START,
                fn () => view('filament.components.auth-context')
            )
            ->renderHook(
                \Filament\View\PanelsRenderHook::FOOTER,
                fn () => view('filament.components.panel-footer')
            )
            ->discoverResources(in: app_path('Filament/Dashboard/Resources'), for: 'App\\Filament\\Dashboard\\Resources')
            ->discoverPages(in: app_path('Filament/Dashboard/Pages'), for: 'App\\Filament\\Dashboard\\Pages')
            ->pages([
                Pages\Dashboard::class,
            ])
            ->discoverWidgets(in: app_path('Filament/Dashboard/Widgets'), for: 'App\\Filament\\Dashboard\\Widgets')
            ->widgets([
                Widgets\AccountWidget::class,
                \App\Filament\Dashboard\Widgets\UserStatsOverview::class,
                \App\Filament\Dashboard\Widgets\UserOrdersChart::class,
                \App\Filament\Dashboard\Widgets\UserRecentActivity::class,
            ])
            ->renderHook(
                \Filament\View\PanelsRenderHook::USER_MENU_BEFORE,
                fn (): string => \Illuminate\Support\Facades\Blade::render(<<<'HTML'
                    @if(auth()->check() && !auth()->user()->is_admin)
                        @include('filament.components.header-balance')
                    @endif
                HTML)
            )
            ->renderHook(
                \Filament\View\PanelsRenderHook::CONTENT_START,
                fn (): string => \Illuminate\Support\Facades\Blade::render(<<<'HTML'
                    @if(auth()->check())
                        @livewire('banner-announcements')
                    @endif
                HTML)
            )
            ->renderHook(
                \Filament\View\PanelsRenderHook::BODY_END,
                fn (): string => \Illuminate\Support\Facades\Blade::render(<<<'HTML'
                    @include('filament.components.browser-push')
                HTML)
            )
            ->middleware([
                EncryptCookies::class,
                AddQueuedCookiesToResponse::class,
                StartSession::class,
                AuthenticateSession::class,
                ShareErrorsFromSession::class,
                VerifyCsrfToken::class,
                SubstituteBindings::class,
                DisableBladeIconComponents::class,
                DispatchServingFilamentEvent::class,
            ])
            ->authMiddleware([
                Authenticate::class,
            ])
            ->renderHook(
                'panels::user-menu.before',
                fn (): string => '
                    <a href="' . route('support.whatsapp') . '" target="_blank" class="se-support-link">
                        <svg class="w-5 h-5 text-green-600 dark:text-white" fill="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                             <path d="M17.472 14.382c-.297-.149-1.758-.867-2.03-.967-.273-.099-.471-.148-.67.15-.197.297-.767.966-.94 1.164-.173.199-.347.223-.644.075-.297-.15-1.255-.463-2.39-1.475-.883-.788-1.48-1.761-1.653-2.059-.173-.297-.018-.458.13-.606.134-.133.298-.347.446-.52.149-.174.198-.298.298-.497.099-.198.05-.371-.025-.52-.075-.149-.669-1.612-.916-2.207-.242-.579-.487-.5-.669-.51-.173-.008-.371-.01-.57-.01-.198 0-.52.074-.792.372-.272.297-1.04 1.016-1.04 2.479 0 1.462 1.065 2.875 1.213 3.074.149.198 2.096 3.2 5.077 4.487.709.306 1.262.489 1.694.625.712.227 1.36.195 1.871.118.571-.085 1.758-.719 2.006-1.413.248-.694.248-1.289.173-1.413-.074-.124-.272-.198-.57-.347m-5.421 7.403h-.004a9.87 9.87 0 01-5.031-1.378l-.361-.214-3.741.982.998-3.648-.235-.374a9.86 9.86 0 01-1.51-5.26c.001-5.45 4.436-9.884 9.888-9.884 2.64 0 5.122 1.03 6.988 2.898a9.825 9.825 0 012.893 6.994c-.003 5.45-4.437 9.884-9.885 9.884m8.413-18.297A11.815 11.815 0 0012.05 0C5.495 0 .16 5.335.157 11.892c0 2.096.547 4.142 1.588 5.945L.057 24l6.305-1.654a11.882 11.882 0 005.683 1.448h.005c6.554 0 11.89-5.335 11.893-11.893a11.821 11.821 0 00-3.48-8.413Z"/>
                        </svg>
                        <span>Soporte</span>
                    </a>
                ',
            );
    }
}
