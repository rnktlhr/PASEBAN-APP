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

class AdminPanelProvider extends PanelProvider
{
    public function panel(Panel $panel): Panel
    {
        return $panel
            ->default()
            ->id('admin')
            ->path('admin')
            ->login(\App\Filament\Pages\Auth\Login::class)
            ->authGuard('admin')
            ->authPasswordBroker('users')
            ->darkMode(false)
            ->brandName(fn () => setting('app_nama', 'Paseban') . ' Admin')
            // Logo + nama PASEBAN + kepanjangan di navbar panel
            ->brandLogo(fn () => new \Illuminate\Support\HtmlString(view('partials.brand-paseban', ['warna' => 'gelap', 'tinggi' => 40])->render()))
            ->brandLogoHeight('2.75rem')
            ->favicon(asset('images/logo-paseban.png'))
            ->maxContentWidth(\Filament\Support\Enums\Width::Full)
            ->colors([
                'primary' => Color::Orange,
                'gray' => Color::Slate,
            ])
            ->font('Inter')
            ->discoverResources(in: app_path('Filament/Resources'), for: 'App\\Filament\\Resources')
            ->discoverPages(in: app_path('Filament/Pages'), for: 'App\\Filament\\Pages')
            ->pages([
                \App\Filament\Pages\Dashboard::class,
            ])
            ->discoverWidgets(in: app_path('Filament/Widgets'), for: 'App\\Filament\\Widgets')
            ->widgets([
                Widgets\AccountWidget::class,
            ])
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
            // Tombol aksesibilitas yang sama dengan halaman publik
            ->renderHook(
                \Filament\View\PanelsRenderHook::BODY_END,
                fn (): string => view('partials.aksesibilitas')->render(),
            )
            ->navigationItems([
                \Filament\Navigation\NavigationItem::make('Panduan')
                    ->icon('heroicon-o-question-mark-circle')
                    ->url(fn (): string => \App\Support\PanduanPeran::url(auth()->user()), shouldOpenInNewTab: true)
                    ->sort(100),
            ])
            ->navigationGroups([
                'Master Data',
                'Pemantauan',
                'Pembinaan',
                'Konten',
                'Sistem',
            ])
            ->renderHook(
                \Filament\View\PanelsRenderHook::HEAD_END,
                fn (): string => \Illuminate\Support\Facades\Blade::render('
                <style>
                    .fi-ta-cell .fi-badge { min-width: 140px; justify-content: center; }
                    .fi-ta-header-cell-sort-btn svg { transition: all 0.3s ease-in-out; }
                    .fi-ta-content { transition: opacity 0.3s ease-in-out; }
                </style>
                ')
            );
    }
}
