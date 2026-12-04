<?php

namespace App\Filament\Pages;

use Filament\Pages\Dashboard as BaseDashboard;
use Illuminate\Contracts\Support\Htmlable;

/**
 * Dasbor panel Admin dan panel Dinas (Dinas/OPD, Diskominfo, Bappeda)
 * dengan judul "Dashboard PASEBAN" dan sapaan sesuai peran yang login.
 */
class Dashboard extends BaseDashboard
{
    // Didaftarkan langsung di panel provider, tidak lewat discovery.
    protected static bool $isDiscovered = false;

    public static function getNavigationLabel(): string
    {
        return 'Dashboard';
    }

    public function getTitle(): string | Htmlable
    {
        return 'Dashboard ' . setting('app_nama', 'PASEBAN');
    }

    public function getSubheading(): string | Htmlable | null
    {
        $user = auth()->user();
        if (! $user) {
            return null;
        }

        $peran = match (true) {
            $user->isAdmin() => 'Admin BPS',
            $user->isKominfo() => 'Diskominfo',
            $user->isBappeda() => 'Bappeda',
            default => $user->dinas?->nama ?? 'Dinas / OPD',
        };

        $tanggal = now()->locale('id')->translatedFormat('l, j F Y');

        $nama = filament()->getUserName($user);

        // Nama akun Admin/Diskominfo/Bappeda sering sama dengan perannya; jangan ditulis dua kali.
        $bagian = ["Selamat datang, {$nama}"];
        if (mb_strtolower($nama) !== mb_strtolower($peran)) {
            $bagian[] = $peran;
        }
        $bagian[] = $tanggal;

        return implode(' · ', $bagian);
    }
}
