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

class DinasPanelProvider extends PanelProvider
{
    public function panel(Panel $panel): Panel
    {
        return $panel
            ->id('dinas')
            ->path('dinas')
            ->login()
            ->authGuard('web')
            ->authPasswordBroker('users')
            ->darkMode(false)
            ->tenant(\App\Models\Dinas::class, slugAttribute: 'slug')
            ->brandName(fn () => setting('app_nama', 'Paseban'))
            ->maxContentWidth(\Filament\Support\Enums\Width::Full)
            ->colors([
                'primary' => Color::Teal,
                'gray' => Color::Slate,
            ])
            ->discoverResources(in: app_path('Filament/Resources'), for: 'App\\Filament\\Resources')
            ->discoverPages(in: app_path('Filament/Pages'), for: 'App\\Filament\\Pages')
            ->pages([
                Pages\Dashboard::class,
            ])
            ->discoverWidgets(in: app_path('Filament/Widgets'), for: 'App\\Filament\\Widgets')
            ->widgets([
                Widgets\AccountWidget::class,
            ])
            ->navigationGroups([
                'Pemantauan',
                'Pembinaan',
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
            ->renderHook(
                \Filament\View\PanelsRenderHook::HEAD_END,
                fn (): string => \Illuminate\Support\Facades\Blade::render('
                <style>
                    .fi-ta-cell .fi-badge { min-width: 140px; justify-content: center; }
                    .fi-tenant-menu-trigger { pointer-events: none; cursor: default; }
                    .fi-tenant-menu-trigger svg.fi-tenant-menu-trigger-chevron { visibility: hidden; }
                    .fi-tenant-menu-trigger > svg:last-of-type { visibility: hidden; }
                </style>
                ')
            )
            ->renderHook(
                \Filament\View\PanelsRenderHook::CONTENT_START,
                function (): string {
                    $user = auth()->user();
                    if (! $user || ! ($user->isKominfo() || $user->isBappeda())) {
                        return '';
                    }

                    $peran = $user->isKominfo()
                        ? 'Walidata (Dinas Komunikasi dan Informatika)'
                        : 'Bappeda';

                    return \Illuminate\Support\Facades\Blade::render('
                        <div style="margin: 24px 0 16px; padding: 12px 16px; border-radius: 10px; background: #f0fdfa; border: 1px solid #99f6e4; color: #115e59; font-size: 13.5px; display: flex; align-items: center; gap: 10px;">
                            <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" style="flex-shrink: 0; color: #0d9488;">
                                <circle cx="12" cy="12" r="10"></circle>
                                <line x1="12" y1="16" x2="12" y2="12"></line>
                                <line x1="12" y1="8" x2="12.01" y2="8"></line>
                            </svg>
                            <div>
                                Anda masuk sebagai <strong>' . e($peran) . '</strong>. Untuk melihat dan memverifikasi data milik dinas/OPD lain, buka menu <strong>Pemantauan &rarr; Kegiatan Statistik / Romantik / Metadata</strong> lalu gunakan kolom pencarian atau tombol <strong>Filter Dinas / OPD</strong> di pojok kanan atas tabel.
                            </div>
                        </div>
                    ');
                }
            );
    }
}
