<?php

namespace App\Models;

use App\Models\Concerns\LogsActivity;
use Filament\Models\Contracts\HasName;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Str;

class Dinas extends Model implements HasName
{
    use LogsActivity;

    protected $table = 'dinas';

    public function getFilamentName(): string
    {
        return $this->nama ?? $this->singkatan ?? 'Dinas';
    }

    protected $fillable = [
        'nama',
        'singkatan',
        'slug',
        'instansi_code',
    ];

    protected static function booted(): void
    {
        static::saving(function (self $dinas): void {
            if (filled($dinas->slug)) {
                return;
            }

            if ($dinas->nama && str_contains(strtolower($dinas->nama), 'komunikasi dan informatika')) {
                $candidate = config('paseban.seed.kominfo_slug', 'diskominfo');
            } else {
                $base = trim(($dinas->singkatan ?: $dinas->nama) . ($dinas->instansi_code ? '-' . $dinas->instansi_code : ''));
                $candidate = Str::slug($base) ?: 'dinas-' . Str::lower(Str::random(6));
            }

            $slug = $candidate;
            $counter = 1;
            while (
                static::where('slug', $slug)
                    ->when($dinas->exists, fn (Builder $q) => $q->whereKeyNot($dinas->getKey()))
                    ->exists()
            ) {
                $slug = $candidate . '-' . $counter++;
            }

            $dinas->slug = $slug;
        });
    }

    /**
     * Filter hanya Perangkat Daerah (OPD) — mengecualikan Kalurahan,
     * BUMN/BUMD, dan instansi vertikal/non-OPD.
     */
    public function scopeOpd(Builder $query): Builder
    {
        $excludedPrefixes = [
            'Kalurahan %',
            'Perumda%',
            'PT %',
            'Bank %',
            'Kantor %',
            'Balai %',
            'Kejaksaan %',
            'Kementerian %',
            'Lembaga %',
            'Pengadilan %',
            'Kepolisian %',
            'Rumah Tahanan%',
            'Otoritas %',
            'Palang Merah%',
            'Komisi %',
            'Badan Pusat Statistik%',
            'Badan Penyelenggara%',
            'Badan Meteorologi%',
            'Badan Narkotika%',
            'Badan Amil%',
            'Badan Kependudukan%',
        ];

        foreach ($excludedPrefixes as $prefix) {
            $query->where('nama', 'not like', $prefix);
        }

        return $query;
    }

    public function users(): HasMany
    {
        return $this->hasMany(User::class, 'id_dinas');
    }

    public function kegiatanStatistik(): HasMany
    {
        return $this->hasMany(KegiatanStatistik::class, 'id_dinas');
    }

    public function kehadiranPembinaan(): HasMany
    {
        return $this->hasMany(KehadiranPembinaan::class, 'id_dinas');
    }

    public function pembinaan(): BelongsToMany
    {
        return $this->belongsToMany(Pembinaan::class, 'kehadiran_pembinaan', 'id_dinas', 'id_pembinaan')
            ->using(KehadiranPembinaan::class)
            ->withPivot('id', 'hadir')
            ->withTimestamps();
    }
}
