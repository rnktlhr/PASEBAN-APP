<?php

namespace App\Models;

use App\Enums\Role;
use App\Models\Concerns\LogsActivity;
use Database\Factories\UserFactory;
use Filament\Models\Contracts\FilamentUser;
use Filament\Models\Contracts\HasDefaultTenant;
use Filament\Models\Contracts\HasName;
use Filament\Models\Contracts\HasTenants;
use Filament\Panel;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Illuminate\Support\Collection;

class User extends Authenticatable implements HasName, FilamentUser, HasTenants, HasDefaultTenant
{
    use LogsActivity;

    /** @use HasFactory<UserFactory> */
    use HasFactory, Notifiable;

    protected $table = 'users';

    protected $fillable = [
        'nama',
        'email',
        'password',
        'role',
        'id_dinas',
    ];

    protected $hidden = [
        'password',
        'remember_token',
    ];

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'password' => 'hashed',
            'role' => Role::class,
        ];
    }

    /**
     * Nama tampilan untuk Filament Panel (karena kolom database adalah `nama`, bukan `name`).
     */
    public function getFilamentName(): string
    {
        return $this->nama ?? 'Pengguna';
    }

    /**
     * Kontrol hak akses masuk ke Filament Panel:
     * - Panel 'admin' eksklusif untuk Admin BPS (/admin).
     * - Panel 'dinas' eksklusif untuk Dinas, Kominfo, dan Bappeda (/dinas).
     */
    public function canAccessPanel(Panel $panel): bool
    {
        if ($panel->getId() === 'admin') {
            return $this->isAdmin();
        }

        if ($panel->getId() === 'dinas') {
            return $this->hasRole(Role::DINAS, Role::KOMINFO, Role::BAPPEDA);
        }

        return false;
    }

    /**
     * Tenant (Dinas) default saat pertama kali login ke Panel Dinas.
     * Memastikan akun Kominfo masuk dengan identitas Dinas Komunikasi dan Informatika,
     * bukan dinas urutan pertama di database (Perumdam).
     */
    public function getDefaultTenant(Panel $panel): ?Model
    {
        if ($this->dinas) {
            return $this->dinas;
        }

        if ($this->id_dinas) {
            $ownDinas = Dinas::find($this->id_dinas);
            if ($ownDinas) {
                return $ownDinas;
            }
        }

        if ($this->isKominfo()) {
            $kominfoSlug = config('paseban.seed.kominfo_slug', 'diskominfo');
            return Dinas::where('slug', $kominfoSlug)->first()
                ?? Dinas::where('nama', 'like', '%Komunikasi dan Informatika%')->first()
                ?? Dinas::orderBy('nama')->first();
        }

        if ($this->isBappeda()) {
            return Dinas::where('nama', 'like', '%Perencanaan Pembangunan%')->first()
                ?? Dinas::orderBy('nama')->first();
        }

        return null;
    }

    /**
     * Daftar tenant (Dinas) yang dapat diakses oleh user.
     * Wajib diimplementasikan karena DinasPanelProvider menggunakan multi-tenancy.
     */
    public function getTenants(Panel $panel): array|Collection
    {
        // Kominfo/Bappeda cukup di panel dinasnya sendiri: resource Romantik/Metadata/Kegiatan
        // tidak di-scope per tenant, sehingga data semua dinas tetap terlihat lewat filter tabel.
        if ($this->hasRole(Role::KOMINFO, Role::BAPPEDA)) {
            $defaultTenant = $this->getDefaultTenant($panel);

            return $defaultTenant ? collect([$defaultTenant]) : collect();
        }

        if ($this->dinas) {
            return collect([$this->dinas]);
        }

        $dinas = Dinas::find($this->id_dinas);
        return $dinas ? collect([$dinas]) : collect();
    }

    /**
     * Validasi apakah user berhak mengakses tenant (Dinas) tertentu.
     */
    public function canAccessTenant(Model $tenant): bool
    {
        if ($this->hasRole(Role::KOMINFO, Role::BAPPEDA)) {
            $defaultTenant = $this->getDefaultTenant(filament()->getCurrentPanel());

            return $defaultTenant && (int) $defaultTenant->id === (int) $tenant->id;
        }

        return (int) $this->id_dinas === (int) $tenant->id;
    }

    /**
     * Cek apakah user memiliki salah satu role yang diberikan.
     */
    public function hasRole(Role ...$roles): bool
    {
        $current = $this->role instanceof Role
            ? $this->role
            : Role::tryFrom((string) $this->role);

        return $current !== null && in_array($current, $roles, true);
    }

    public function isAdmin(): bool
    {
        return $this->hasRole(Role::ADMIN_BPS);
    }

    public function isKominfo(): bool
    {
        return $this->hasRole(Role::KOMINFO);
    }

    public function isDinas(): bool
    {
        return $this->hasRole(Role::DINAS);
    }

    public function isBappeda(): bool
    {
        return $this->hasRole(Role::BAPPEDA);
    }

    public function dinas(): BelongsTo
    {
        return $this->belongsTo(Dinas::class, 'id_dinas');
    }
}
