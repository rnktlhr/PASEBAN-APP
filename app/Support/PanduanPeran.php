<?php

namespace App\Support;

use App\Models\User;

/**
 * Tautan ke halaman Panduan yang langsung membuka langkah sesuai peran pengguna.
 */
class PanduanPeran
{
    public static function kunci(?User $user): string
    {
        return match (true) {
            $user === null => 'publik',
            $user->isAdmin() => 'admin',
            $user->isKominfo() => 'kominfo',
            $user->isBappeda() => 'bappeda',
            default => 'dinas',
        };
    }

    public static function url(?User $user): string
    {
        return route('public.panduan', ['peran' => static::kunci($user)]);
    }
}
