<?php

namespace App\Http\Responses;

use Filament\Auth\Http\Responses\Contracts\LoginResponse as LoginResponseContract;
use Filament\Facades\Filament;
use Illuminate\Http\RedirectResponse;
use Livewire\Features\SupportRedirects\Redirector;

/**
 * Pengalihan setelah login:
 * - Login di Panel Admin (/admin/login) -> selalu mengarah ke Dashboard Admin (/admin).
 * - Login di Panel Dinas (/dinas/login) -> selalu mengarah ke Dashboard Dinas milik akun yang login (/dinas/{tenant}).
 * Menghapus url.intended sisa sesi akun sebelumnya agar tidak memicu 404 saat berganti akun.
 */
class LoginResponse implements LoginResponseContract
{
    public function toResponse($request): RedirectResponse | Redirector
    {
        session()->forget('url.intended');

        $panel = Filament::getCurrentOrDefaultPanel();

        // 1. Panel Admin (/admin/login)
        if ($panel->getId() === 'admin') {
            return redirect()->to($panel->getUrl());
        }

        // 2. Panel Dinas (/dinas/login)
        $user = Filament::auth()->user();
        $tenant = Filament::getUserDefaultTenant($user);

        if ($tenant) {
            return redirect()->to($panel->getUrl($tenant));
        }

        return redirect()->to($panel->getUrl());
    }
}
