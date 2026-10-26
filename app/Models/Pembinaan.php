<?php

namespace App\Models;

use App\Imports\KehadiranPembinaanImport;
use App\Models\Concerns\LogsActivity;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Storage;
use Maatwebsite\Excel\Facades\Excel;
use Throwable;

class Pembinaan extends Model
{
    use LogsActivity;

    protected $table = 'pembinaan';

    protected $fillable = [
        'judul',
        'tanggal',
        'deskripsi',
        'file_absensi',
    ];

    protected static function booted(): void
    {
        static::saved(function (self $pembinaan): void {
            if ($pembinaan->file_absensi && ($pembinaan->wasRecentlyCreated || $pembinaan->wasChanged('file_absensi'))) {
                $pembinaan->importFileAbsensi();
            }
        });
    }

    public function importFileAbsensi(): void
    {
        if (! $this->file_absensi) {
            return;
        }

        $fullPath = null;
        if (Storage::disk('local')->exists($this->file_absensi)) {
            $fullPath = Storage::disk('local')->path($this->file_absensi);
        } elseif (Storage::disk('public')->exists($this->file_absensi)) {
            $fullPath = Storage::disk('public')->path($this->file_absensi);
        } elseif (is_file($this->file_absensi)) {
            $fullPath = $this->file_absensi;
        }

        if (! $fullPath || ! is_file($fullPath)) {
            return;
        }

        try {
            Excel::import(new \App\Imports\FirstSheetOnly(new KehadiranPembinaanImport($this)), $fullPath);
        } catch (Throwable $e) {
            Log::warning('Gagal mengimpor file absensi pembinaan: ' . $e->getMessage());
        }
    }

    protected function casts(): array
    {
        return [
            'tanggal' => 'date',
        ];
    }

    public function kehadiranPembinaan(): HasMany
    {
        return $this->hasMany(KehadiranPembinaan::class, 'id_pembinaan');
    }

    public function dinas(): BelongsToMany
    {
        return $this->belongsToMany(Dinas::class, 'kehadiran_pembinaan', 'id_pembinaan', 'id_dinas')
            ->using(KehadiranPembinaan::class)
            ->withPivot('id', 'hadir')
            ->withTimestamps();
    }
}
