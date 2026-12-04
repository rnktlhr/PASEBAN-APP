<?php

namespace App\Filament\Pages\Auth;

use Filament\Auth\Pages\Login as BaseLogin;
use Illuminate\Contracts\Support\Htmlable;

/**
 * Halaman login dua kolom: identitas PASEBAN di kiri, formulir di kanan.
 * Dipakai panel Admin dan panel Dinas (Dinas/OPD, Diskominfo, Bappeda).
 */
class Login extends BaseLogin
{
    protected static string $layout = 'filament.auth.layout-login';

    public function hasLogo(): bool
    {
        return false;
    }

    public function getHeading(): string | Htmlable | null
    {
        return 'Masuk';
    }

    public function getSubheading(): string | Htmlable | null
    {
        return filament()->getId() === 'admin'
            ? 'Masuk sebagai Admin BPS Kabupaten Bantul.'
            : 'Untuk akun Dinas/OPD, Diskominfo, dan Bappeda.';
    }
}
